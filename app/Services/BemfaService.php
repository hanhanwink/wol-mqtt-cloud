<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class BemfaService
{
    protected $uid;
    protected $baseUrl;
    protected $mqttPushUrl;
    protected $timeout;

    const PROTOCOL_MQTT = 1;
    const PROTOCOL_TCP = 3;

    const DEVICE_TYPE_SWITCH = '006';

    public function __construct()
    {
        $config = config('services.bemfa');
        $this->uid = $config['uid'];
        $this->baseUrl = $config['base_url'];
        $this->mqttPushUrl = $config['mqtt_push_url'];
        $this->timeout = $config['timeout'];
    }

    public function registerSwitchDevice(string $topic): array
    {
        if (!str_ends_with($topic, self::DEVICE_TYPE_SWITCH)) {
            return [
                'success' => false,
                'code' => 40009,
                'message' => '开关设备主题名称必须以006结尾'
            ];
        }

        if (!preg_match('/^[a-zA-Z0-9]{1,64}$/', $topic)) {
            return [
                'success' => false,
                'code' => 40009,
                'message' => '主题名称仅限字母和数字，最大长度64'
            ];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("{$this->baseUrl}/v1/createTopic", [
                    'uid' => $this->uid,
                    'topic' => $topic,
                    'type' => self::PROTOCOL_MQTT,
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return [
                    'success' => true,
                    'code' => 0,
                    'message' => '设备注册成功',
                    'data' => $result['data'] ?? null
                ];
            } else {
                return [
                    'success' => false,
                    'code' => $result['code'] ?? 40000,
                    'message' => $result['message'] ?? '未知错误'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'code' => 40000,
                'message' => '请求失败: ' . $e->getMessage()
            ];
        }
    }

    public function publishStatus(string $topic, string $status): array
    {
        $status = strtoupper(trim($status));
        
        if (!in_array($status, ['ON', 'OFF'])) {
            return [
                'success' => false,
                'code' => 10002,
                'message' => '状态值只能是ON或OFF'
            ];
        }

        try {
            $response = Http::timeout($this->timeout)
                ->get($this->mqttPushUrl, [
                    'uid' => $this->uid,
                    'topic' => $topic,
                    'msg' => $status,
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return [
                    'success' => true,
                    'code' => 0,
                    'message' => '状态推送成功',
                    'data' => $result['data'] ?? null
                ];
            } else {
                return [
                    'success' => false,
                    'code' => $result['code'] ?? 40000,
                    'message' => $result['message'] ?? '未知错误'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'code' => 40000,
                'message' => '请求失败: ' . $e->getMessage()
            ];
        }
    }

    public function deleteTopic(string $topic): array
    {
        try {
            $response = Http::timeout($this->timeout)
                ->withHeaders(['Content-Type' => 'application/json'])
                ->post("{$this->baseUrl}/v1/deleteTopic", [
                    'uid' => $this->uid,
                    'topic' => $topic,
                    'type' => self::PROTOCOL_MQTT,
                ]);

            $result = $response->json();

            if (isset($result['code']) && $result['code'] === 0) {
                return [
                    'success' => true,
                    'code' => 0,
                    'message' => '主题删除成功',
                    'data' => $result['data'] ?? null
                ];
            } else {
                return [
                    'success' => false,
                    'code' => $result['code'] ?? 40000,
                    'message' => $result['message'] ?? '未知错误'
                ];
            }
        } catch (\Exception $e) {
            return [
                'success' => false,
                'code' => 40000,
                'message' => '请求失败: ' . $e->getMessage()
            ];
        }
    }
}