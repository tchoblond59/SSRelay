<?php

namespace PluginTests;

use Illuminate\Support\Facades\Event;
use Tchoblond59\SSRelay\Events\SSRelayEvent;
use Tchoblond59\SSRelay\Models\SSRelay;
use Tchoblond59\SSRelay\Models\SSRelayConfig;

class PluginTest extends TestCase
{
    public function testAnonymousControlIsRedirectedToLogin(): void
    {
        $this->post('/SSRelay/action/toggle')->assertRedirect('/login');
    }

    public function testFirstControlCreatesDefaultConfigurationAndPublishesState(): void
    {
        Event::fake([SSRelayEvent::class]);
        $sensor = $this->sensor(SSRelay::class);
        $widget = $this->widget($sensor);
        $this->expectPublications([['plugin-tests/42/1/1/1/2', '1']]);
        $this->post('/SSRelay/action/toggle', ['id' => $widget->id, 'state' => 'on'])->assertStatus(200);
        $this->assertDatabaseHas('ssrelay_config', ['sensor_id' => $sensor->id, 'type' => 'default']);
        Event::assertDispatched(SSRelayEvent::class);
    }

    public function testTimedRelayPublishesOnThenOff(): void
    {
        $sensor = $this->sensor(SSRelay::class);
        $widget = $this->widget($sensor);
        $config = new SSRelayConfig();
        $config->forceFill(['sensor_id' => $sensor->id, 'type' => 'temporisé', 'delay' => 0]);
        $config->save();
        $this->expectPublications([
            ['plugin-tests/42/1/1/1/2', '1'], ['plugin-tests/42/1/1/1/2', '0'],
        ]);
        $this->post('/SSRelay/action/toggle', ['id' => $widget->id])->assertStatus(200);
    }

    public function testConfigurationUsesSensorIdRatherThanAssumingMatchingConfigurationId(): void
    {
        $this->sensor(SSRelay::class, 9);
        $sensor = $this->sensor(SSRelay::class);
        $this->widget($sensor);
        $config = SSRelayConfig::getFromSensor($sensor->id);
        $this->assertNotSame($sensor->id, $config->id);
        $this->post('/SSRelay/update/'.$sensor->id, ['type' => 'default'])->assertRedirect('/error/403');
        auth()->user()->assignRole(\Spatie\Permission\Models\Role::create(['name' => 'tech']));
        $this->post('/SSRelay/update/'.$sensor->id, ['type' => 'temporisé', 'delay' => 100])->assertStatus(302);
        $this->assertDatabaseHas('ssrelay_config', ['id' => $config->id, 'sensor_id' => $sensor->id, 'delay' => 100]);
        $this->postJson('/SSRelay/update/'.$sensor->id, ['type' => 'temporisé', 'delay' => -1])->assertStatus(422);
    }

    public function testDeletingSensorConfigurationLeavesOtherSensorsIntact(): void
    {
        $first = $this->sensor(SSRelay::class);
        $second = $this->sensor(SSRelay::class, 2);
        foreach ([$first, $second] as $sensor) {
            $config = new SSRelayConfig();
            $config->sensor_id = $sensor->id;
            $config->save();
        }
        SSRelay::findOrFail($first->id)->onDelete();
        $this->assertDatabaseMissing('ssrelay_config', ['sensor_id' => $first->id]);
        $this->assertDatabaseHas('ssrelay_config', ['sensor_id' => $second->id]);
    }
}
