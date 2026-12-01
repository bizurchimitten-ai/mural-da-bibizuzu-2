<?php

namespace Tests;

use App\Actions\Raffle\ConfigureNumberPool;
use App\Support\RaffleSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    /**
     * A maioria dos testes foi escrita com a faixa 1 a 1500 (números pequenos
     * deixam os testes mais legíveis). A faixa padrão do projeto (1500 a 3000)
     * é testada em NumberRangeTest, que desliga isto.
     */
    protected bool $useSimpleNumbering = true;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->useSimpleNumbering && in_array(RefreshDatabase::class, class_uses_recursive($this), true)) {
            app(ConfigureNumberPool::class)->handle(1, 1500);
            app(RaffleSettings::class)->save(['raffle.first_number' => 1, 'raffle.total_numbers' => 1500]);
        }
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
