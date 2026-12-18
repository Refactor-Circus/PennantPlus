# Tasks: Keen 4 history and lock refresh

## Group 1: Keen 4 adoption
depends on: none
files: composer.json, config/pennantplus.php, src/PennantPlusServiceProvider.php, src/Mcp/PennantPlusServer.php, phpunit.xml.dist, tests/TestCase.php, tests/Pest.php, tests/HistoryOffTestCase.php, tests/HistoryOff/HistoryOffTest.php, tests/Feature/HistoryTest.php, tests/Feature/ComposerTest.php, tests/Cortex/CortexTest.php, tests/WithoutAtrium/WithoutAtriumTestCase.php
criteria: 1, 3, 4, 5, 6, 7, 8, 9

- [ ] 1.1 Write tests for the flags, the history-off suite, Cortex's tool list, the Keen requirement and the HTTP guard
- [ ] 1.2 Require Keen ^4.0, refresh the local lock, add the flags, register the route and tool, boot Keen in the without-Atrium suite
- [ ] 1.3 Run composer test:unit; all green

## Group 2: Docs
depends on: 1
files: README.md, AGENTS.md, UPGRADE.md, CHANGELOG.md, resources/boost/skills/pennantplus-development/SKILL.md
criteria: 2, 10

- [ ] 2.1 Check DocumentationTest's assertions
- [ ] 2.2 Update README, AGENTS.md, UPGRADE.md, CHANGELOG.md and the boost skill
- [ ] 2.3 Run composer test:unit; all green
