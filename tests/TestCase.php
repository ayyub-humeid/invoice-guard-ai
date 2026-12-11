<?php

namespace Tests;

use App\Models\Company;
use App\Tenancy\CompanyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** Database tests work inside one company unless they say otherwise. */
    protected function setUp(): void
    {
        parent::setUp();

        if (in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            CompanyContext::set(Company::factory()->create()->id);
        }
    }
}
