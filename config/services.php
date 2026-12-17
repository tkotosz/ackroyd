<?php

declare(strict_types=1);

use Ackroyd\Cli;
use Ackroyd\Core\AdobeIo\AdobeApi;
use Ackroyd\Core\AdobeIo\Aio;
use Ackroyd\Core\AdobeIo\ConsoleApi;
use Ackroyd\Core\AdobeIo\MeshAccess;
use Ackroyd\Core\AdobeIo\MeshApi;
use Ackroyd\Core\AdobeIo\RuntimeApi;
use Ackroyd\Core\AdobeIo\Targets;
use Ackroyd\Core\Browser;
use Ackroyd\Core\EgressIp;
use Ackroyd\Core\Fastly\FastlyApi;
use Ackroyd\Core\Home;
use Ackroyd\Core\MagentoCloud;
use Ackroyd\Core\Policy;
use Ackroyd\Core\Tunnels;
use Ackroyd\SelfUpdate\Releases;
use Ackroyd\SelfUpdate\Swap;
use Ackroyd\SelfUpdate\SwapAtExit;
use Ackroyd\SelfUpdate\ThisPhar;
use Tkotosz\Container\Container;
use Turnout\Console\Commands;
use Turnout\Console\Guard;
use Turnout\Environment;

// What autowiring can't handle: every other class is created from its constructor. Settings come
// from the environment Ackroyd runs in (a phar has no .env file); none is required.
return [
    // the commands, and the policy asked before each one runs (ACKROYD_ALLOW)
    Commands::class => Cli::class,
    Guard::class => Policy::class,
    Policy::class => static fn (Container $c): Policy => new Policy(
        $c->get(Environment::class)->variable('ACKROYD_ALLOW'),
    ),

    // the only folder Ackroyd writes to: ACKROYD_HOME, or ~/.ackroyd
    Home::class => static fn (Container $c): Home => Home::of(
        $c->get(Environment::class)->variable('ACKROYD_HOME'),
        $c->get(Environment::class)->variable('HOME'),
    ),

    // the programs it runs: found on the PATH, or named (the tests name fakes)
    MagentoCloud::class => static fn (Container $c): MagentoCloud => new MagentoCloud(
        $c->get(Environment::class)->variable(MagentoCloud::SETTING, 'magento-cloud') ?? 'magento-cloud',
    ),
    Tunnels::class => static fn (Container $c): Tunnels => new Tunnels(
        $c->get(Environment::class)->variable(Tunnels::SETTING, 'ssh') ?? 'ssh',
        $c->get(Home::class),
    ),
    Browser::class => static fn (Container $c): Browser => new Browser(
        $c->get(Environment::class)->variable(Browser::SETTING, Browser::default()) ?? Browser::default(),
    ),
    EgressIp::class => static fn (Container $c): EgressIp => new EgressIp(
        $c->get(Environment::class)->variable(EgressIp::SETTING, EgressIp::DEFAULT) ?? EgressIp::DEFAULT,
    ),

    // Fastly's API (the tests serve their own)
    FastlyApi::class => static fn (Container $c): FastlyApi => new FastlyApi(
        $c->get(Environment::class)->variable('ACKROYD_FASTLY_API', FastlyApi::URL) ?? FastlyApi::URL,
    ),

    // Adobe's `aio` (its login and selection, read only), the Developer Console's API and API
    // Mesh's (the tests serve their own), and the organization and mesh project to use when no
    // option names them
    Aio::class => static fn (Container $c): Aio => new Aio(
        $c->get(Environment::class)->variable(Aio::SETTING, 'aio') ?? 'aio',
    ),
    ConsoleApi::class => static fn (Container $c): ConsoleApi => new ConsoleApi(
        $c->get(AdobeApi::class),
        $c->get(Environment::class)->variable('ACKROYD_ADOBE_CONSOLE_API', ConsoleApi::URL) ?? ConsoleApi::URL,
    ),
    MeshApi::class => static fn (Container $c): MeshApi => new MeshApi(
        $c->get(AdobeApi::class),
        $c->get(Environment::class)->variable('ACKROYD_MESH_API', MeshApi::URL) ?? MeshApi::URL,
        $c->get(Environment::class)->variable(MeshApi::KEY_SETTING, MeshApi::API_KEY) ?? MeshApi::API_KEY,
    ),
    Targets::class => static fn (Container $c): Targets => new Targets(
        $c->get(Aio::class),
        $c->get(ConsoleApi::class),
        $c->get(Environment::class)->variable(Targets::ORG_SETTING),
    ),
    MeshAccess::class => static fn (Container $c): MeshAccess => new MeshAccess(
        $c->get(Aio::class),
        $c->get(Targets::class),
        $c->get(MeshApi::class),
        $c->get(Environment::class)->variable(MeshAccess::PROJECT_SETTING),
    ),
    // I/O Runtime's API, read with a workspace's Runtime login (the tests serve their own)
    RuntimeApi::class => static fn (Container $c): RuntimeApi => new RuntimeApi(
        $c->get(AdobeApi::class),
        $c->get(Environment::class)->variable('ACKROYD_RUNTIME_API', RuntimeApi::URL) ?? RuntimeApi::URL,
    ),

    // the phar running, which self-update replaces (none from a checkout), and where it reads the
    // latest release (the tests serve their own)
    ThisPhar::class => static fn (): ThisPhar => ThisPhar::running(),
    // the phar running is swapped for the new one when the run ends (SwapAtExit says why)
    Swap::class => SwapAtExit::class,
    Releases::class => static fn (Container $c): Releases => new Releases(
        $c->get(Environment::class)->variable('ACKROYD_RELEASES_URL', Releases::LATEST) ?? Releases::LATEST,
    ),
];
