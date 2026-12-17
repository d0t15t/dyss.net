# OCR API

Provides an `ocr_api` service that extracts text from image files using a swappable provider plugin system. Ships with a Tesseract CLI provider submodule and an optional AI Automators integration submodule.

## Modules

| Module | Purpose |
|---|---|
| `ocr_api` | Core service and provider plugin system |
| `ocr_api_tesseract` | Tesseract CLI provider |
| `ocr_ai_automators` | AI Automators rules that populate text fields via OCR |

## Requirements

The `ocr_api_tesseract` submodule requires the `tesseract` binary. In DDEV it is installed automatically via `.ddev/web-build/Dockerfile`. On other environments:

```bash
# Debian/Ubuntu
apt-get install tesseract-ocr tesseract-ocr-eng

# macOS
brew install tesseract
```

Additional language packs follow the same pattern (`tesseract-ocr-fra`, `tesseract-ocr-deu`, etc.).

## Usage

Inject `OcrServiceInterface` or fetch the service by its interface alias:

```php
// Constructor injection (preferred)
public function __construct(
  private readonly \Drupal\ocr_api\OcrServiceInterface $ocr,
) {}

// One-off
$ocr = \Drupal::service(\Drupal\ocr_api\OcrServiceInterface::class);
```

```php
// From an absolute path
$text = $ocr->recognizePath('/var/www/html/files/scan.png');

// From a Drupal stream-wrapper URI
$text = $ocr->recognizeUri('public://uploads/receipt.jpg');

// From a managed File entity
$text = $ocr->recognizeUri($file->getFileUri());
```

Both methods return the recognised text as a plain string and throw `\InvalidArgumentException` if the file cannot be found, or `\RuntimeException` if the provider fails.

## Configuration

Active provider and per-provider settings live in `ocr_api.settings`:

```yaml
# config/install/ocr_api.settings.yml
provider: tesseract
provider_settings:
  tesseract:
    binary: tesseract   # path to binary, or just 'tesseract' if on $PATH
    language: eng       # Tesseract language code(s), e.g. 'eng+fra'
```

Change the active provider at runtime:

```bash
drush cset ocr_api.settings provider my_custom_provider
```

## Adding a custom provider

1. Create a class in any module's `Plugin/OcrProvider/` directory.
2. Extend `OcrProviderBase` and decorate with `#[OcrProvider]`.
3. Implement `recognize(string $imagePath): string` and `isAvailable(): bool`.

```php
namespace Drupal\my_module\Plugin\OcrProvider;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\ocr_api\Attribute\OcrProvider;
use Drupal\ocr_api\OcrProviderBase;

#[OcrProvider(
  id: 'my_provider',
  label: new TranslatableMarkup('My Cloud OCR'),
  description: new TranslatableMarkup('Sends images to My Cloud OCR API.'),
)]
final class MyProvider extends OcrProviderBase {

  protected function defaultConfiguration(): array {
    return ['api_key' => ''];
  }

  public function isAvailable(): bool {
    return !empty($this->configuration['api_key']);
  }

  public function recognize(string $imagePath): string {
    // Call your API, return extracted text.
  }

}
```

Provider configuration is passed as `$configuration` to `createInstance()` from `ocr_api.settings:provider_settings.<id>`. Clear caches after adding a new provider (`drush cr`).

## AI Automators integration (`ocr_ai_automators`)

Enable the submodule to get two AI Automator rules:

| Rule ID | Output field type |
|---|---|
| `ocr:image_to_text_long` | `text_long` |
| `ocr:image_to_string_long` | `string_long` |

Both rules accept `file` or `image` fields as the source. No prompt or AI provider is needed — OCR runs entirely locally via the configured provider.

**Setup:** on any content type, open the field settings for a `text_long` or `string_long` field, add an AI Automator rule, set the base field to the image/file field, and select the OCR rule.
