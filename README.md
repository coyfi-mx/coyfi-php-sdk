# Coyfi PHP SDK

Coyfi PHP SDK

## Requisitos

- PHP 7.4 o superior.
- `guzzlehttp/guzzle` ^7.2 (se instala como dependencia).

## Uso

```php
use Coyfi\Coyfi;

// Credenciales (key/secret) del RFC emisor, generadas en el web app de Coyfi.
// El tercer parámetro es opcional; si no se pasa se usa COYFI_API_URL o https://api.coyfi.mx/api/.
Coyfi::setup($key, $secret);
```

### Varios emisores en el mismo proceso

Cada petición usa las credenciales del último `Coyfi::setup()`, así que basta con llamarlo antes de operar con cada emisor:

```php
foreach ($emisores as $emisor) {
    Coyfi::setup($emisor->coyfi_key, $emisor->coyfi_secret);
    $cfdi->stamp();
}
```

### Errores

- Errores 4xx de la API → `Coyfi\Exceptions\APIException`: `getMessage()`, `getStatusCode()` y `getErrors()` (errores de validación por campo en las respuestas 422).
- Errores 5xx y de conexión → las excepciones de Guzzle (`GuzzleHttp\Exception\ServerException`, `ConnectException`); todas implementan `GuzzleHttp\Exception\GuzzleException`.

### Impuestos

`Tax` y `PaymentRelatedDocumentTax` aceptan `is_retention` (`false` por defecto = traslado; `true` = retención).

## License

Released under the MIT License, see [LICENSE](LICENSE).
