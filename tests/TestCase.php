<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Every test runs against the seeded demo dataset (separate terra_brokerage_test DB). */
    protected $seed = true;
}
