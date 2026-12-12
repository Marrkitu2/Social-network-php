<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Response;

final class NotificationController extends Controller
{
    public function index(Request $request): Response
    {
        $me = $this->userId();
        $notifications = $this->app->notifications->latest($me);
        // Se marcan como leídas al verlas; las nuevas se resaltan en esta visita.
        $this->app->notifications->markAllRead($me);

        return $this->render('notifications/index', ['notifications' => $notifications]);
    }
}
