<?php

declare(strict_types=1);

namespace ContaoPageCookieBundle;

use ContaoPageCookieBundle\EventListener\NotificationCenterListener;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;
use Terminal42\NotificationCenterBundle\Event\CreateParcelEvent;

/**
 * @author Web ex Machina <https://www.webexmachina.fr>
 */
class ContaoPageCookieBundle extends AbstractBundle
{
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('cookie_name')
                    ->info('Name of the signed cookie holding the granted accesses.')
                    ->defaultValue('cpc_access')
                    ->cannotBeEmpty()
                ->end()
            ->end()
        ;
    }

    /**
     * @param array{cookie_name: string} $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()->set('contao_page_cookie.cookie_name', $config['cookie_name']);
        $container->import('../config/services.yaml');

        // Notification Center is optional: only wire its listener when installed
        if (class_exists(CreateParcelEvent::class)) {
            $container->services()
                ->set(NotificationCenterListener::class)
                ->autowire()
                ->autoconfigure()
            ;
        }
    }
}
