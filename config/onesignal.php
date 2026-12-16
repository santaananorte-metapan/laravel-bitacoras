<?php

return array(
    /*
	|--------------------------------------------------------------------------
	| One Signal App Id
	|--------------------------------------------------------------------------
	|
	|
	*/
    'app_id' => env('ONESIGNAL_APP_ID'),

    /*
	|--------------------------------------------------------------------------
	| Rest API Key
	|--------------------------------------------------------------------------
	|
    |
	|
	*/
    'rest_api_key' => env('ONESIGNAL_REST_API_KEY'),
    'user_auth_key' => env('USER_AUTH_KEY'),

    /*
	|--------------------------------------------------------------------------
	| Android Notification Channel (opcional)
	|--------------------------------------------------------------------------
	|
	| ID de una categoría creada en el panel de OneSignal (Settings > Push >
	| Android Notification Categories) de ESTA app. Vacío = canal por defecto.
	|
	*/
    'android_channel_id' => env('ONESIGNAL_ANDROID_CHANNEL_ID'),

    /*
	|--------------------------------------------------------------------------
	| Segmento destino
	|--------------------------------------------------------------------------
	|
	| Las notificaciones de tickets se envían a este segmento del panel de
	| OneSignal. "All" = todos los dispositivos suscritos (en esta app los
	| segmentos "Total Subscriptions" / "Subscribed Users" responden vacíos).
	|
	*/
    'segmento' => env('ONESIGNAL_SEGMENTO', 'All'),

    /*
	|--------------------------------------------------------------------------
	| Guzzle Timeout
	|--------------------------------------------------------------------------
	|
    |
	|
	*/
    'guzzle_client_timeout' => env('ONESIGNAL_GUZZLE_CLIENT_TIMEOUT', 0),
);
