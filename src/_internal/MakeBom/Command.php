<?php

declare(strict_types=1);

/*
 * This file is part of CycloneDX PHP Composer Plugin.
 *
 * Licensed under the Apache License, Version 2.0 (the "License");
 * you may not use this file except in compliance with the License.
 * You may obtain a copy of the License at
 *
 *   http://www.apache.org/licenses/LICENSE-2.0
 *
 * Unless required by applicable law or agreed to in writing, software
 * distributed under the License is distributed on an "AS IS" BASIS,
 * WITHOUT WARRANTIES OR CONDITIONS OF ANY KIND, either express or implied.
 * See the License for the specific language governing permissions and
 * limitations under the License.
 *
 * SPDX-License-Identifier: Apache-2.0
 * Copyright (c) OWASP Foundation. All Rights Reserved.
 */

namespace CycloneDX\Composer\_internal\MakeBom;

use Composer\Command\BaseCommand;
use Composer\Factory as ComposerFactory;
use Composer\IO\IOInterface;
use CycloneDX\Composer\_internal\Properties;
use CycloneDX\Contrib\Bom\Utils\BomUtils;
use CycloneDX\Contrib\License\Factories\LicenseFactory;
use CycloneDX\Core\Models\Property;
use CycloneDX\Core\Serialization;
use CycloneDX\Core\Spec\Format as SpecFormat;
use CycloneDX\Core\Spec\SpecFactory;
use CycloneDX\Core\Validation\Validator;
use CycloneDX\Core\Validation\Validators;
use DateTime;
use DomainException;
use Exception;
use Override;
use Symfony\Component\Console\Exception\LogicException;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Throwable;

/**
 * @internal
 *
 * @template TSpec
 *
 * @author jkowalleck
 */
class Command extends BaseCommand
{
    /**
     * @throws LogicException When the command name is empty
     */
    public function __construct(
        string $name,
        private readonly Options $options,
        private readonly ComposerFactory $composerFactory,
    ) {
        parent::__construct($name);
    }

    #[Override]
    protected function configure(): void
    {
        $this
            ->setDefinition($this->options->getDefinition())
            ->setDescription('Generate a CycloneDX Bill of Materials from a PHP Composer project.')
        ;
    }

    /*
     * ALL LOG OUTPUT MUST BE WRITTEN AS ERROR, SO OUTPUT REDIRECT/PIPE OF RESULT WORKS PROPERLY
     */

    #[Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = $this->getIO();

        try {
            $this->options->setFromInput($input);
        } catch (Throwable $error) {
            $io->writeErrorRaw((string) $error, true, IOInterface::DEBUG);
            $io->writeError(\sprintf('<error>InputError: %s</error>', OutputFormatter::escape($error->getMessage())));

            return self::INVALID;
        }
        $io->writeErrorRaw(__METHOD__.' Options: '.var_export($this->options, true), verbosity: IOInterface::DEBUG);

        try {
            $bom = $this->generateBom($io, $this->makeSpec());
            $this->validateBom($bom, $io);
            $this->writeBom($bom, $io);
        } catch (Errors\ValidationError $error) {
            $io->writeErrorRaw((string) $error, true, IOInterface::DEBUG);
            $io->writeError(
                [
                    '<error>Failed to generate a formally valid BOM.</error>',
                    '<warning>Please report the issue and provide the manifests of the current project to:</warning>',
                    '<warning>https://github.com/CycloneDX/cyclonedx-php-composer/issues/new?template=ValidationError-report.md&labels=ValidationError&title=%5BValidationError%5D</warning>',
                ]
            );

            return self::FAILURE;
        } catch (Throwable $error) {
            $io->writeErrorRaw($error::class.' - '.(string) $error, true, IOInterface::DEBUG);
            $io->writeError(\sprintf('<error>Unexpected Error: %s</error>', OutputFormatter::escape($error->getMessage())));

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    /**
     * @throws Throwable on error
     *
     * @return TSpec
     *
     * @psalm-suppress InvalidReturnType,InvalidReturnStatement -- psalm has issues with template TSpec
     */
    private function makeSpec()
    {
        return SpecFactory::makeForVersion($this->options->specVersion);
    }

    /**
     * @param TSpec $spec
     *
     * @throws Throwable on error
     */
    private function generateBom(IOInterface $io, $spec): string
    {
        $io->writeError('<info>generate BOM...</info>', verbosity: IOInterface::VERBOSE);

        $builder = new Builder(
            \in_array('dev', $this->options->omit),
            \in_array('plugin', $this->options->omit),
            $this->options->mainComponentVersion,
            new LicenseFactory(
                new \CycloneDX\Core\Spdx\LicenseIdentifiers(),
                new \Composer\Spdx\SpdxLicenses()
            )
        );

        $composerFile = $this->options->composerFile;
        $projectDir = null === $composerFile
             ? null
             : \dirname($composerFile);
        $io->writeError(
            \sprintf('<info>composerFile=%s projectDir=%s</info>', OutputFormatter::escape($composerFile ?? ''), OutputFormatter::escape($projectDir ?? '')),
            verbosity: IOInterface::DEBUG);
        $subjectComposer = $this->composerFactory->createComposer($io, $composerFile, cwd: $projectDir, fullLoad: true);
        /** @psalm-suppress RedundantConditionGivenDocblockType -- as with lowest-compatible dependencies this is needed  */
        \assert($subjectComposer instanceof \Composer\Composer);
        $io->writeError('<info>generate base SBOM from composers\'s evidences...</info>', verbosity: IOInterface::VERBOSE);
        $bom = $builder->createSbomFromComposer($subjectComposer);
        unset($subjectComposer);

        if ($this->options->outputReproducible) {
            $bom->getMetadata()->getProperties()->addItems(
                new Property(Properties::Name_Reproducible, Properties::Value_True));
        }
        if (!$this->options->outputReproducible) {
            try {
                $bom->setSerialNumber(BomUtils::randomSerialNumber());
            } catch (Exception) {
                /* pass */
            }
            $bom->getMetadata()->setTimestamp(new DateTime());
        }

        $io->writeError('<info>fetch tools...</info>', verbosity: IOInterface::VERBOSE);
        $bom->getMetadata()->getTools()->addItems(
            ...Builder::createToolsFromComposer(
                $this->requireComposer(),
                $this->options->getToolsVersionOverride(),
                $this->options->getToolsExcludeLibs(),
                $this->options->getToolsExcludeComposer()
            ));

        $io->writeError('<info>serialize BOM...</info>', verbosity: IOInterface::VERBOSE);
        /**
         * @var Serialization\Serializer $serializer
         *
         * @psalm-suppress MixedArgumentTypeCoercion -- psalm has issues wth template TSpec for $spec
         */
        $serializer = match ($this->options->outputFormat) {
            SpecFormat::JSON => new Serialization\JsonSerializer(new Serialization\JSON\NormalizerFactory($spec)),
            SpecFormat::XML => new Serialization\XmlSerializer(new Serialization\DOM\NormalizerFactory($spec)),
            default => throw new DomainException("unsupported format: {$this->options->outputFormat->name}"),
        };
        $io->writeErrorRaw('using '.$serializer::class, verbosity: IOInterface::DEBUG);

        return $serializer->serialize($bom, prettyPrint: true);
    }

    /**
     * @throws Errors\ValidationError on validation errors
     * @throws Throwable              on error
     */
    private function validateBom(string $bom, IOInterface $io): void
    {
        if (false === $this->options->validate) {
            $io->writeError('<info>skipped BOM validation.</info>', verbosity: IOInterface::VERBOSE);

            return;
        }
        $io->writeError('<info>validate BOM...</info>', verbosity: IOInterface::VERBOSE);
        /**
         * @var Validator $validator
         **/
        $validator = match ($this->options->outputFormat) {
            SpecFormat::JSON => new Validators\JsonStrictValidator($this->options->specVersion),
            SpecFormat::XML => new Validators\XmlValidator($this->options->specVersion),
            default => throw new DomainException("unsupported format: {$this->options->outputFormat->name}"),
        };
        $io->writeErrorRaw('using '.$validator::class, verbosity: IOInterface::DEBUG);

        try {
            $validationError = $validator->validateString($bom);
        } catch (Throwable $err) {
            throw new Errors\ValidationError('unexpected '.$err::class, previous: $err);
        }
        if (null !== $validationError) {
            throw new Errors\ValidationError($validationError->getMessage());
        }
    }

    /**
     * @throws Throwable on error
     */
    private function writeBom(string $bom, IOInterface $io): void
    {
        $io->writeError('<info>write BOM...</info>', verbosity: IOInterface::VERBOSE);

        $outputFile = $this->options->outputFile;
        $outputStream = Options::VALUE_OUTPUT_FILE_STDOUT === $outputFile
            ? \STDOUT
            : @fopen($outputFile, 'wb');
        if (false === $outputStream) {
            throw new Errors\OutputError("failed to open output: $outputFile");
        }

        $written = fwrite($outputStream, $bom);
        if (false === $written) {
            throw new Errors\OutputError("failed to write BOM: $outputFile");
        }

        $io->writeError(
            \sprintf('<info>wrote %d bytes to %s</info>', $written, OutputFormatter::escape($outputFile)),
            verbosity: IOInterface::VERY_VERBOSE);
    }
}
