<?php
// websocket_http_bridge.php

use Ratchet\Http\HttpServer;
use Ratchet\WebSocket\WsServer;
use Ratchet\Server\IoServer;
use React\Socket\SocketServer;
use React\Http\HttpServer as ReactHttpServer;
use React\Http\Message\Response;

require 'vendor/autoload.php';

class WebSocketHttpBridge {
    protected $clients;
    protected $wsServer;
    
    public function __construct($wsServer) {
        $this->clients = new \SplObjectStorage;
        $this->wsServer = $wsServer;
    }
    
    public function handleHttpRequest($request) {
        // Handle HTTP POST requests to push data to WebSocket
        if ($request->getMethod() === 'POST') {
            $body = (string) $request->getBody();
            $data = json_decode($body, true);
            
            if ($data) {
                // Broadcast to all WebSocket clients
                $this->broadcastToWebSocket($data);
                
                return new Response(
                    200,
                    ['Content-Type' => 'application/json'],
                    json_encode(['status' => 'ok', 'message' => 'Data broadcasted'])
                );
            }
        }
        
        return new Response(
            400,
            ['Content-Type' => 'application/json'],
            json_encode(['status' => 'error', 'message' => 'Invalid request'])
        );
    }
    
    private function broadcastToWebSocket($data) {
        // This would need access to your WebSocket server's client list
        // You might need to modify your TrackingServer class to accept broadcasts
        foreach ($this->wsServer->getClients() as $client) {
            $client->send(json_encode($data));
        }
    }
}

// Start WebSocket server
$trackingServer = new TrackingServer();
$wsServer = new WsServer($trackingServer);
$httpServer = new HttpServer($wsServer);

$socket = new SocketServer('0.0.0.0:8080');
$ioServer = new IoServer($httpServer, $socket);

// Start HTTP bridge on another port
$httpBridge = new WebSocketHttpBridge($trackingServer);
$httpSocket = new SocketServer('0.0.0.0:8081');
$httpServer = new ReactHttpServer($httpBridge);
$httpServer->listen($httpSocket);

echo "WebSocket server running on ws://0.0.0.0:8080\n";
echo "HTTP bridge running on http://0.0.0.0:8081\n";

$ioServer->run();