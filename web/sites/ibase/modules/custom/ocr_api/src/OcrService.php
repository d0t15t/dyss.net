<?php

declare(strict_types=1);

namespace Drupal\ocr_api;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;

/**
 * Routes OCR requests to the configured provider plugin.
 */
final class OcrService implements OcrServiceInterface {

  /**
   * Cached provider instance for the duration of the request.
   *
   * Re-created only if getProvider() is called after the config changes,
   * which does not happen within a single request.
   */
  private ?OcrProviderInterface $providerCache = NULL;

  public function __construct(
    private readonly OcrProviderManager $providerManager,
    private readonly FileSystemInterface $fileSystem,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * {@inheritdoc}
   */
  public function recognizePath(string $absolutePath): string {
    if (!file_exists($absolutePath)) {
      throw new \InvalidArgumentException("File not found: $absolutePath");
    }

    $provider = $this->getProvider();
    $logger   = $this->loggerFactory->get('ocr_api');

    try {
      $text = $provider->recognize($absolutePath);
      $logger->info('OCR completed via @provider on @file.', [
        '@provider' => $provider->getPluginId(),
        '@file'     => $this->fileSystem->basename($absolutePath),
      ]);
      return $text;
    }
    catch (\RuntimeException $e) {
      $logger->error('OCR failed via @provider: @msg', [
        '@provider' => $provider->getPluginId(),
        '@msg'      => $e->getMessage(),
      ]);
      throw $e;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function recognizeUri(string $fileUri): string {
    $realPath = $this->fileSystem->realpath($fileUri);
    if ($realPath === FALSE) {
      throw new \InvalidArgumentException("Cannot resolve URI to a file: $fileUri");
    }
    // Delegate to recognizePath(), which performs the file_exists() guard.
    return $this->recognizePath($realPath);
  }

  /**
   * {@inheritdoc}
   */
  public function getProvider(): OcrProviderInterface {
    if ($this->providerCache === NULL) {
      $config     = $this->configFactory->get('ocr_api.settings');
      $providerId = $config->get('provider') ?? 'tesseract';
      $providerCfg = $config->get('provider_settings.' . $providerId) ?? [];
      $this->providerCache = $this->providerManager->createInstance($providerId, $providerCfg);
    }
    return $this->providerCache;
  }

  /**
   * {@inheritdoc}
   */
  public function getProviderDefinitions(): array {
    return $this->providerManager->getDefinitions();
  }

}
