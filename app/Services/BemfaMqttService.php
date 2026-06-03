<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use PhpMqtt\Client\MqttClient;
use PhpMqtt\Client\ConnectionSettings;
use PhpMqtt\Client\Exceptions\ConnectException;
use PhpMqtt\Client\Exceptions\MqttClientException;

class BemfaMqttService
{
    protected $uid;
    protected $host;
    protected $port;
    protected $useSsl;
    protected $client;
    protected $wolService;
    protected $targetMacAddress;
    protected $topic;
    protected $running = false;
    protected $reconnectDelay;
    protected $maxReconnectAttempts;
    protected $reconnectBackoff;
    protected $reconnectAttempts = 0;

    public function __construct(WolService $wolService)
    {
        $config = config('services.bemfa');
        $this->uid = $config['uid'];
        $this->host = $config['mqtt_host'];
        $this->port = $config['mqtt_port'];
        $this->useSsl = $config['use_ssl'] ?? false;
        $this->reconnectDelay = $config['reconnect_delay'];
        $this->maxReconnectAttempts = $config['max_reconnect_attempts'];
        $this->reconnectBackoff = $config['reconnect_backoff'];
        $this->wolService = $wolService;
    }

    public function setTargetMacAddress(string $macAddress): void
    {
        $this->targetMacAddress = $macAddress;
    }

    public function connect(): bool
    {
        if (empty($this->uid)) {
            echo "错误: BEMFA_UID 未配置\n";
            Log::error('MQTT连接失败: BEMFA_UID未配置');
            return false;
        }

        try {
            echo "正在连接 MQTT 服务器: {$this->host}:{$this->port} (SSL: " . ($this->useSsl ? '是' : '否') . ")\n";
            echo "客户端ID: {$this->uid}\n";

            $connectionSettings = (new ConnectionSettings())
                ->setKeepAliveInterval(60)
                ->setConnectTimeout(10)
                ->setUseTls($this->useSsl);

            $this->client = new MqttClient($this->host, $this->port, $this->uid);
            $this->client->connect($connectionSettings);

            $this->reconnectAttempts = 0;
            return true;
        } catch (MqttClientException $e) {
            $errorMsg = 'MQTT客户端异常: ' . $e->getMessage();
            echo "客户端异常: {$errorMsg}\n";
            Log::error($errorMsg);
            return false;
        } catch (\Exception $e) {
            $errorMsg = '连接异常: ' . $e->getMessage();
            echo "异常: {$errorMsg}\n";
            Log::error($errorMsg);
            return false;
        }
    }

    public function subscribe(string $topic): bool
    {
        if (!$this->client) {
            return false;
        }

        $this->topic = $topic;

        try {
            $this->client->subscribe($topic, function ($topic, $message) {
                $this->handleMessage($topic, $message);
            }, 0);

            return true;
        } catch (\Exception $e) {
            Log::error('MQTT订阅失败: ' . $e->getMessage());
            return false;
        }
    }

    public function listen(): void
    {
        if (!$this->client) {
            return;
        }

        $this->running = true;

        while ($this->running) {
            try {
                $this->client->loop(true, 1);
            } catch (\Exception $e) {
                Log::error('MQTT循环异常: ' . $e->getMessage());
                $this->client = null;
                $this->tryReconnect();
            }

            if (!$this->client || !$this->client->isConnected()) {
                $this->tryReconnect();
            }
        }
    }

    protected function tryReconnect(): void
    {
        if (!$this->running) {
            return;
        }

        $this->reconnectAttempts++;

        if ($this->maxReconnectAttempts > 0 && $this->reconnectAttempts > $this->maxReconnectAttempts) {
            Log::error('已达到最大重连次数，停止尝试');
            $this->running = false;
            return;
        }

        $delay = $this->reconnectDelay * pow($this->reconnectBackoff, $this->reconnectAttempts - 1);
        $delay = min($delay, 60);

        echo "[" . date('Y-m-d H:i:s') . "] 尝试重连... (第 {$this->reconnectAttempts} 次，等待 {$delay} 秒)\n";

        sleep($delay);

        if ($this->connect()) {
            echo "[" . date('Y-m-d H:i:s') . "] 重连成功\n";

            if ($this->topic && $this->subscribe($this->topic)) {
                echo "[" . date('Y-m-d H:i:s') . "] 重新订阅主题: {$this->topic}\n";
            }
        } else {
            echo "[" . date('Y-m-d H:i:s') . "] 重连失败\n";
        }
    }

    protected function handleMessage(string $topic, string $message): void
    {
        $message = strtoupper(trim($message));
        Log::info("Received message: $message");

        if ($message === 'ON' && $this->targetMacAddress) {
            $success = $this->wolService->wake($this->targetMacAddress);

            if ($success) {
                echo "[" . date('Y-m-d H:i:s') . "] 收到ON指令，已发送WOL魔法包到 " . $this->targetMacAddress . "\n";
            } else {
                echo "[" . date('Y-m-d H:i:s') . "] 发送WOL魔法包失败\n";
            }
        } else if ($message === 'OFF') {
            echo "[" . date('Y-m-d H:i:s') . "] 收到OFF指令，无需操作\n";
        }
    }

    public function disconnect(): void
    {
        $this->running = false;

        if ($this->client) {
            try {
                $this->client->disconnect();
            } catch (\Exception $e) {
                Log::error('MQTT断开连接失败: ' . $e->getMessage());
            }
            $this->client = null;
        }
    }

    public function stop(): void
    {
        $this->running = false;
    }
}
