<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| Only Feature tests boot the Laravel application. Unit tests under
| tests/Unit/Domain run as plain PHPUnit cases so the domain layer is
| verified without any framework bootstrap.
|
*/

pest()->extend(TestCase::class)->in('Feature');
