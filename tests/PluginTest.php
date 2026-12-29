<?php

namespace PluginTests;

use Illuminate\Support\Facades\Event;
use Tchoblond59\SSRelay\Events\SSRelayEvent;
use Tchoblond59\SSRelay\Models\SSRelay;
use Tchoblond59\SSRelay\Models\SSRelayConfig;

class PluginTest extends TestCase
{
    public function testNativeActionWaitsForAnObservedState(): void
    {
        $sensor = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE);
        $widget = $this->widget($sensor);
        $device = app(\App\Devices\DeviceRegistry::class)->resolve($sensor);
        $this->assertNull($device->isOn());
        $frame = ['node_address' => 42, 'sensor_address' => 1, 'command' => 1,
            'type' => 2, 'created_at' => '2026-01-02 12:00:00'];
        \Illuminate\Support\Facades\DB::table('messages')->insert($frame + ['ack' => 0, 'value' => '0']);
        $this->assertFalse($device->isOn());
        $this->expectPublications([['plugin-tests/42/1/1/1/2', '1']]);
        $this->postJson("/dashboard/$widget->dashboard_id/widget/$widget->id/action", ['action' => 'on'])
            ->assertOk()->assertJsonPath('status', 'sent')->assertJsonStructure(['commandId']);
        $this->assertFalse($device->isOn());
        \Illuminate\Support\Facades\DB::table('messages')->insert($frame + ['ack' => 1, 'value' => '1']);
        $this->assertTrue($device->isOn());
    }

    public function testDisabledRelayRejectsBothEndpoints(): void
    {
        $widget = $this->widget($this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE));
        app(\App\Plugins\PluginManager::class)->discover();
        $this->postJson("/dashboard/$widget->dashboard_id/widget/$widget->id/action", ['action' => 'on'])->assertForbidden();
        $this->postJson('/SSRelay/action/toggle', ['id' => $widget->id, 'state' => 'on'])->assertForbidden();
    }

    public function testAnonymousControlIsRedirectedToLogin(): void
    {
        $this->post('/SSRelay/action/toggle')->assertRedirect('/login');
    }

    public function testFirstControlCreatesDefaultConfigurationAndPublishesState(): void
    {
        Event::fake([SSRelayEvent::class]);
        $sensor = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE);
        $widget = $this->widget($sensor);
        $this->expectPublications([['plugin-tests/42/1/1/1/2', '1']]);
        $this->post('/SSRelay/action/toggle', ['id' => $widget->id, 'state' => 'on'])->assertStatus(200);
        $this->assertDatabaseHas('ssrelay_config', ['sensor_id' => $sensor->id, 'type' => 'default']);
        Event::assertDispatched(SSRelayEvent::class);
    }

    public function testTimedRelayPublishesOnThenOff(): void
    {
        $sensor = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE);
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
        $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE, 9);
        $sensor = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE);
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
        $first = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE);
        $second = $this->sensor(\Tchoblond59\SSRelay\SSRelayPlugin::TYPE, 2);
        foreach ([$first, $second] as $sensor) {
            $config = new SSRelayConfig();
            $config->sensor_id = $sensor->id;
            $config->save();
        }
        (new \Tchoblond59\SSRelay\SSRelayPlugin())->deviceDeleting('relay', (string) $first->id);
        $this->assertDatabaseMissing('ssrelay_config', ['sensor_id' => $first->id]);
        $this->assertDatabaseHas('ssrelay_config', ['sensor_id' => $second->id]);
    }

    public function testFrameDescriptionRequiresASetMessage(): void
    {
        $plugin = new \Tchoblond59\SSRelay\SSRelayPlugin();
        $frame = fn (int $command) => new \LaraHome\Contracts\Messages\MessageFrame(
            1, 2, $command, 2, 0, '0', $plugin::TYPE
        );
        self::assertSame('Relais désactivé', $plugin->describeMessage($frame(1))?->title);
        self::assertNull($plugin->describeMessage($frame(2)));
    }
}
