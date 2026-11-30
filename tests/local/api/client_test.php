<?php
// This file is part of Moodle - https://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <https://www.gnu.org/licenses/>.

namespace mod_spotplayer\local\api;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/filelib.php');

/**
 * Tests for the SpotPlayer API client.
 *
 * @package    mod_spotplayer
 * @category   test
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 * @covers     \mod_spotplayer\local\api\client
 * @covers     \mod_spotplayer\local\api\api_exception
 */
final class client_test extends \advanced_testcase {
    /** @var string A licence id in SpotPlayer format. */
    private const LICENSEID = '5dcab540796f5d4d48a6570f';

    /** @var array Headers passed to curl::setHeader(). */
    private array $headers = [];

    /**
     * Build a curl double that returns a fixed response.
     *
     * @param string $method 'post' or 'get', the method expected to be called once.
     * @param string $response Raw response body.
     * @param int $httpcode HTTP status code.
     * @param int $errno Curl error number.
     * @return \curl&\PHPUnit\Framework\MockObject\MockObject
     */
    private function curl_double(string $method, string $response, int $httpcode = 200, int $errno = 0) {
        $curl = $this->getMockBuilder(\curl::class)
            ->onlyMethods(['setHeader', 'post', 'get', 'get_errno', 'get_info'])
            ->getMock();
        $curl->method('setHeader')->willReturnCallback(function ($header) {
            $this->headers = array_merge($this->headers, (array) $header);
        });
        $curl->expects($this->once())->method($method)->willReturn($response);
        $curl->expects($this->never())->method($method === 'post' ? 'get' : 'post');
        $curl->method('get_errno')->willReturn($errno);
        $curl->method('get_info')->willReturn(['http_code' => $httpcode]);
        return $curl;
    }

    public function test_create_license_sends_documented_request(): void {
        $response = '{"_id":"' . self::LICENSEID . '","key":"0001abc","url":"/5e07/91d0/"}';
        $curl = $this->curl_double('post', $response);
        $curl->expects($this->once())->method('post')
            ->with(
                'https://panel.spotplayer.ir/license/edit/',
                $this->callback(function ($body) {
                    $this->assertIsString($body);
                    $this->assertStringContainsString('علی', $body, 'Unicode must not be escaped');
                    $this->assertSame([
                        'course' => ['5d2ee35bcddc092a304ae5eb'],
                        'name' => 'علی رضایی',
                        'watermark' => ['texts' => [['text' => '09121112266']]],
                    ], json_decode($body, true));
                    return true;
                })
            );

        $client = new client('secret-key', $curl);
        $result = $client->create_license([
            'course' => ['5d2ee35bcddc092a304ae5eb'],
            'name' => 'علی رضایی',
            'watermark' => ['texts' => [['text' => '09121112266']]],
        ]);

        $this->assertSame(self::LICENSEID, $result['_id']);
        $this->assertSame('0001abc', $result['key']);
        $this->assertSame('/5e07/91d0/', $result['url']);
        $this->assertContains('Content-Type: application/json', $this->headers);
        $this->assertContains('$API: secret-key', $this->headers);
        $this->assertContains('$LEVEL: -1', $this->headers);
    }

    public function test_update_license_posts_to_licence_url(): void {
        $curl = $this->curl_double('post', '{"_id":"' . self::LICENSEID . '"}');
        $curl->expects($this->once())->method('post')
            ->with(
                'https://panel.spotplayer.ir/license/edit/' . self::LICENSEID,
                '{"data":{"limit":{"5d2ee35bcddc092a304ae5eb":"1-5"}}}'
            );

        $client = new client('secret-key', $curl);
        $result = $client->update_license(self::LICENSEID, ['data' => ['limit' => ['5d2ee35bcddc092a304ae5eb' => '1-5']]]);

        $this->assertSame(self::LICENSEID, $result['_id']);
    }

    public function test_get_license_uses_get_with_d_parameter(): void {
        $curl = $this->curl_double('get', '{"_id":"' . self::LICENSEID . '","name":"x"}');
        $curl->expects($this->once())->method('get')
            ->with('https://panel.spotplayer.ir/license/edit/' . self::LICENSEID . '?d=1');

        $client = new client('secret-key', $curl);
        $result = $client->get_license(strtoupper(self::LICENSEID));

        $this->assertSame('x', $result['name']);
        $this->assertContains('$API: secret-key', $this->headers);
    }

    public function test_spotplayer_error_is_reported(): void {
        $curl = $this->curl_double('post', '{"ex":{"msg":"Watermark already used"}}');
        $client = new client('secret-key', $curl);

        try {
            $client->create_license(['course' => ['5d2ee35bcddc092a304ae5eb'], 'name' => 'a', 'watermark' => []]);
            $this->fail('Exception expected');
        } catch (api_exception $e) {
            $this->assertSame('error_api', $e->errorcode);
            $this->assertSame('Watermark already used', $e->a);
            $this->assertStringContainsString('Watermark already used', $e->getMessage());
        }
    }

    public function test_invalid_json_is_rejected(): void {
        $curl = $this->curl_double('post', '<html>Bad gateway</html>', 502);
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_apiresponse', 'mod_spotplayer'));
        $client->update_license(self::LICENSEID, ['name' => 'x']);
    }

    public function test_http_error_without_spotplayer_message_is_rejected(): void {
        $curl = $this->curl_double('get', '{}', 401);
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_apiresponse', 'mod_spotplayer'));
        $client->get_license(self::LICENSEID);
    }

    public function test_create_response_without_id_is_rejected(): void {
        $curl = $this->curl_double('post', '{"key":"abc"}');
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_apiresponse', 'mod_spotplayer'));
        $client->create_license(['course' => ['5d2ee35bcddc092a304ae5eb'], 'name' => 'a', 'watermark' => []]);
    }

    public function test_create_response_with_malformed_id_is_rejected(): void {
        $curl = $this->curl_double('post', '{"_id":"../abc","key":"k"}');
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_apiresponse', 'mod_spotplayer'));
        $client->create_license(['course' => ['5d2ee35bcddc092a304ae5eb'], 'name' => 'a', 'watermark' => []]);
    }

    public function test_api_key_with_line_break_is_refused(): void {
        $this->resetAfterTest();
        set_config('apikey', "secret\r\nX-Injected: 1", 'mod_spotplayer');

        $this->expectException(api_exception::class);
        client::from_config();
    }

    public function test_connection_error_is_reported(): void {
        $curl = $this->curl_double('post', '', 0, 28);
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_apiconnection', 'mod_spotplayer'));
        $client->create_license(['course' => ['5d2ee35bcddc092a304ae5eb'], 'name' => 'a', 'watermark' => []]);
    }

    public function test_invalid_license_id_is_rejected_before_any_request(): void {
        $curl = $this->getMockBuilder(\curl::class)->onlyMethods(['post', 'get'])->getMock();
        $curl->expects($this->never())->method('post');
        $curl->expects($this->never())->method('get');
        $client = new client('secret-key', $curl);

        $this->expectException(api_exception::class);
        $this->expectExceptionMessage(get_string('error_invalidlicenseid', 'mod_spotplayer'));
        $client->update_license('../../dashboard', ['name' => 'x']);
    }

    public function test_from_config(): void {
        $this->resetAfterTest();

        try {
            client::from_config();
            $this->fail('Exception expected');
        } catch (api_exception $e) {
            $this->assertSame('error_apinotconfigured', $e->errorcode);
        }

        set_config('apikey', '  secret-key  ', 'mod_spotplayer');
        $this->assertInstanceOf(client::class, client::from_config());
    }
}
