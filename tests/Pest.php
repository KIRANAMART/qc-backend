<?php

use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
| Feature tests boot the Laravel app through Tests\TestCase.
*/

pest()->extend(TestCase::class)
    ->in('Feature');
