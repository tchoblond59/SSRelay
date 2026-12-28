<?php

namespace Tchoblond59\SSRelay;

use LaraHome\Contracts\Data\PluginDefinition;
use LaraHome\Contracts\Data\WidgetDefinition;
use LaraHome\Contracts\Plugins\ProvidesSettings;
use LaraHome\Contracts\Plugins\ProvidesMessageHandlers;
use LaraHome\Contracts\Widgets\ProvidesWidgets;

final class SSRelayPlugin implements ProvidesWidgets, ProvidesSettings, ProvidesMessageHandlers, \LaraHome\Contracts\Plugins\HasDeviceLifecycle
{
    public const ID = 'tchoblond59/ssrelay';
    public const TYPE = self::ID.':relay';

    public function definition(): PluginDefinition
    {
        return new PluginDefinition(self::ID, 'SSRelay', 'Relais MySensors simple ou temporisé');
    }

    public function devices(): array
    {
        return ['relay' => Relay::class];
    }

    public function widgets(): array
    {
        return [new WidgetDefinition('relay', 'Relais', 'switch', 'switchable', stateKey: 'on')];
    }

    public function settingsRoutes(): array
    {
        return ['relay' => 'settings.'.self::TYPE];
    }

    public function messageHandlers(): array
    {
        return [EventListener\SSRelayEventListener::class];
    }

    public function deviceCreated(string $type, string $id): void
    {
        // Use the default mode until the user configures the relay.
    }

    public function deviceDeleting(string $type, string $id): void
    {
        Models\SSRelayConfig::where('sensor_id', $id)->delete();
    }
}
