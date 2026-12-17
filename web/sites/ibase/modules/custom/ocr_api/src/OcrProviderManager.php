<?php

declare(strict_types=1);

namespace Drupal\ocr_api;

use Drupal\Core\Cache\CacheBackendInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Plugin\DefaultPluginManager;
use Drupal\ocr_api\Attribute\OcrProvider;

/**
 * Manages OCR provider plugins.
 *
 * Discovers plugins in Plugin/OcrProvider/ across all modules. Any module can
 * add its own provider by placing a class there decorated with #[OcrProvider].
 *
 * @see \Drupal\ocr_api\Attribute\OcrProvider
 * @see \Drupal\ocr_api\OcrProviderInterface
 */
final class OcrProviderManager extends DefaultPluginManager {

  public function __construct(
    \Traversable $namespaces,
    CacheBackendInterface $cache_backend,
    ModuleHandlerInterface $module_handler,
  ) {
    parent::__construct(
      'Plugin/OcrProvider',
      $namespaces,
      $module_handler,
      OcrProviderInterface::class,
      OcrProvider::class,
    );
    $this->alterInfo('ocr_provider_info');
    $this->setCacheBackend($cache_backend, 'ocr_provider_plugins');
  }

}
