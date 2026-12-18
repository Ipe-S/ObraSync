<?php
/**
 * SGR - Health Check Controller
 * Endpoint público para verificar estado del servicio.
 */

namespace App\Controllers;

class HealthController extends BaseController
{
    public function check(): void
    {
        $dbStatus = 'ok';

        try {
            $this->db->fetchOne("SELECT 1 AS [ok]");
        } catch (\Throwable $e) {
            \App\Core\Logger::exception($e, ['origen' => __METHOD__]);
            $dbStatus = 'error';
        }

        $this->response->success([
            'status'   => $dbStatus === 'ok' ? 'healthy' : 'degraded',
            'version'  => '1.0.0',
            'database' => $dbStatus,
            'time'     => date('c'),
        ]);
    }
}
