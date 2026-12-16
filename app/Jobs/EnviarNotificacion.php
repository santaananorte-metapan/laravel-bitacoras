<?php

namespace App\Jobs;

use GuzzleHttp\Client;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use OneSignal;
use Exception;

class EnviarNotificacion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    protected $titulo;
    protected $descripcion;

    /**
     * Envía un push a TODOS los dispositivos suscritos de la app de OneSignal
     * (la app de tickets es interna: instalarla y aceptar notificaciones basta).
     */
    public function __construct($titulo, $descripcion)
    {
        $this->titulo = $titulo;
        $this->descripcion = $descripcion;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        $tituloNoti = $this->titulo;
        $mensajeNoti = $this->descripcion;

        Log::info("=== EnviarNotificacion JOB INICIADO ===");
        Log::info("Mensaje: " . $mensajeNoti);

        try {
            $payload = [
                'app_id'           => config('onesignal.app_id'),
                'contents'         => ['en' => $mensajeNoti],
                'headings'         => ['en' => $tituloNoti],
                'target_channel'   => 'push',
                // segmento por defecto de OneSignal con todos los dispositivos suscritos
                'included_segments' => [config('onesignal.segmento')],
            ];

            // el canal Android pertenece a cada app de OneSignal: solo si está configurado
            if (!empty(config('onesignal.android_channel_id'))) {
                $payload['android_channel_id'] = config('onesignal.android_channel_id');
            }

            $client = new Client();
            $response = $client->post('https://api.onesignal.com/notifications', [
                'json' => $payload,
                'headers' => [
                    'Authorization' => 'Key ' . config('onesignal.rest_api_key'),
                    'Content-Type'  => 'application/json',
                ],
            ]);

            // LOGUEAR RESPUESTA EXITOSA
            Log::info("OneSignal status: " . $response->getStatusCode());
            Log::info("OneSignal response: " . $response->getBody()->getContents());

        } catch (\GuzzleHttp\Exception\ClientException $e) {
            // Error 4xx - respuesta de OneSignal con detalle
            Log::error("OneSignal 4xx: " . $e->getResponse()->getBody()->getContents());
        } catch (\GuzzleHttp\Exception\ServerException $e) {
            // Error 5xx
            Log::error("OneSignal 5xx: " . $e->getResponse()->getBody()->getContents());
        } catch (\GuzzleHttp\Exception\ConnectException $e) {
            // Fallo de conexión / timeout
            Log::error("OneSignal conexión fallida: " . $e->getMessage());
        } catch (\Exception $e) {
            Log::error("Error general: " . $e->getMessage());
        }
    }
}
