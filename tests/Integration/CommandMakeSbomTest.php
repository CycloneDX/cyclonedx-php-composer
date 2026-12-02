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

namespace CycloneDX\Tests\Integration;

use CycloneDX\Composer\_internal\MakeBom\Builder;
use CycloneDX\Composer\_internal\MakeBom\Command;
use CycloneDX\Composer\_internal\MakeBom\Options;
use CycloneDX\Composer\Plugin;
use Generator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\UsesClass;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

#[CoversClass(Command::class)]
#[UsesClass(Plugin::class)]
#[UsesClass(Options::class)]
#[UsesClass(Builder::class)]
final class CommandMakeSbomTest extends CommandTestCase
{
    #[DataProvider('dp')]
    public function testFile(array $input, string $expectedOutput): void
    {
        $outFile = tempnam(sys_get_temp_dir(), 'testMakeSbom');
        $in = new ArrayInput([
            'command' => 'CycloneDX:make-sbom',
            ...$input,
            '--output-file' => $outFile,
            'composer-file' => self::DEMO_ROOT.'/laravel-7.12.0/project/composer.json',
        ]);
        $out = new BufferedOutput(BufferedOutput::VERBOSITY_NORMAL);
        $app = self::make_app((new Plugin())->getCommands()[0]);

        $exitCode = $app->run($in, $out);

        self::assertSame(0, $exitCode);
        self::assertStringContainsString($expectedOutput, file_get_contents($outFile));
    }

    public static function dp(): Generator
    {
        yield 'not reproducible defaults to XML 1.5 with serialnumber' => [
            ['--output-reproducible' => false],
            '<bom xmlns="http://cyclonedx.org/schema/bom/1.5" version="1" serialNumber="',
        ];
        yield 'reproducible defaults to XML 1.5 with no serial number nor timestamp' => [
            ['--output-reproducible' => true],
            <<<'XML'
                <bom xmlns="http://cyclonedx.org/schema/bom/1.5" version="1">
                  <metadata>
                    <tools>
                XML,
        ];
        yield 'reproducible marks metadata property' => [
            ['--output-reproducible' => true, '--output-format' => 'json', '--spec-version' => '1.6'],
            <<<'JSON'
                        "properties": [
                            {
                                "name": "cdx:reproducible",
                                "value": "true"
                            }
                        ]
                    },
                    "components": [
                JSON,
        ];
        yield 'no validate JSON' => [
            ['--output-format' => 'json', '--validate' => false],
            '{',
        ];
        yield 'no validate XML' => [
            ['--output-format' => 'xml', '--validate' => false],
            '<',
        ];
    }
}
