<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

$databaseTestingTrait = extension_loaded('pdo_sqlite')
    ? RefreshDatabase::class
    : DatabaseTruncation::class;

uses(TestCase::class, $databaseTestingTrait)->in('Feature');
