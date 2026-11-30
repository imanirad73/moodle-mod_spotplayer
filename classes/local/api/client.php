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
 * Client for the SpotPlayer licence API.
 *
 * Only calls documented at https://spotplayer.ir/help/api, or used by the official SpotPlayer
 * WordPress plugin, are implemented: create a licence, edit a licence, read a licence.
 *
 * @package    mod_spotplayer
 * @copyright  2026 Ali Imanirad <airid73@gmail.com> {@link https://imanirad.ir}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class client {
    /** @var string Licence endpoint; POST creates, POST with an id edits, GET with an id and d=1 reads. */
    public const LICENSE_URL = 'https://panel.spotplayer.ir/license/edit/';

    /** @var string Pattern of SpotPlayer ids (licences and courses). */
    public const ID_PATTERN = '/^[0-9a-f]{24}$/';

    /** @var int Seconds to wait for a response. */
    private const TIMEOUT = 30;

    /** @var int Seconds to wait for the connection. */
    private const CONNECT_TIMEOUT = 10;

    /** @var string API key of the SpotPlayer account. */
    private string $apikey;

    /** @var \curl|null Curl instance to use; a new one per request when null. */
    private ?\curl $curl;

    /**
     * Constructor.
     *
     * @param string $apikey API key of the SpotPlayer account.
     * @param \curl|null $curl Curl instance, for tests.
     */
    public function __construct(string $apikey, ?\curl $curl = null) {
        $this->apikey = $apikey;
        $this->curl = $curl;
    }

    /**
     * Create a client with the API key from the plugin settings.
     *
     * @return self
     * @throws api_exception If no API key is set.
     */
    public static function from_config(): self {
        $apikey = trim((string) get_config('mod_spotplayer', 'apikey'));
        // A line break would let the key add HTTP headers.
        if ($apikey === '' || preg_match('/[\r\n]/', $apikey)) {
            throw new api_exception('error_apinotconfigured');
        }
        return new self($apikey);
    }

    /**
     * Create a licence.
     *
     * @param array $license Licence fields as documented by SpotPlayer (course, name, watermark, ...).
     * @return array The response, with at least _id, key and url.
     * @throws api_exception
     */
    public function create_license(array $license): array {
        $response = $this->request(self::LICENSE_URL, $license);
        $id = is_string($response['_id'] ?? null) ? \core_text::strtolower($response['_id']) : '';
        if (!preg_match(self::ID_PATTERN, $id) || empty($response['key']) || !is_string($response['key'])) {
            throw new api_exception('error_apiresponse', null, 'Licence created without a valid _id or key');
        }
        $response['_id'] = $id;
        return $response;
    }

    /**
     * Edit a licence. Only the fields given are changed.
     *
     * @param string $licenseid SpotPlayer licence id.
     * @param array $changes Fields to change.
     * @return array The response.
     * @throws api_exception
     */
    public function update_license(string $licenseid, array $changes): array {
        return $this->request(self::LICENSE_URL . self::clean_id($licenseid), $changes);
    }

    /**
     * Read a licence.
     *
     * @param string $licenseid SpotPlayer licence id.
     * @return array The licence fields returned by SpotPlayer.
     * @throws api_exception
     */
    public function get_license(string $licenseid): array {
        return $this->request(self::LICENSE_URL . self::clean_id($licenseid) . '?d=1', null);
    }

    /**
     * Validate and normalise a SpotPlayer id.
     *
     * @param string $id The id.
     * @return string The id in lower case.
     * @throws api_exception If it is not 24 hexadecimal characters.
     */
    public static function clean_id(string $id): string {
        $id = \core_text::strtolower(trim($id));
        if (!preg_match(self::ID_PATTERN, $id)) {
            throw new api_exception('error_invalidlicenseid');
        }
        return $id;
    }

    /**
     * Send a request and decode the response.
     *
     * @param string $url Full URL.
     * @param array|null $body JSON body for a POST request; null for a GET request.
     * @return array Decoded response.
     * @throws api_exception
     */
    private function request(string $url, ?array $body): array {
        $curl = $this->curl ?? new \curl();
        $curl->setHeader([
            'Content-Type: application/json',
            '$API: ' . $this->apikey,
            '$LEVEL: -1',
        ]);
        $options = [
            'CURLOPT_TIMEOUT' => self::TIMEOUT,
            'CURLOPT_CONNECTTIMEOUT' => self::CONNECT_TIMEOUT,
        ];

        if ($body === null) {
            $raw = $curl->get($url, [], $options);
        } else {
            $json = json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($json === false) {
                throw new \coding_exception('Licence data cannot be encoded as JSON: ' . json_last_error_msg());
            }
            $raw = $curl->post($url, $json, $options);
        }

        if ($curl->get_errno()) {
            throw new api_exception('error_apiconnection', null, 'curl error ' . $curl->get_errno() . ' ' . ($curl->error ?? ''));
        }

        $httpcode = (int) ($curl->get_info()['http_code'] ?? 0);
        $response = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($response)) {
            throw new api_exception('error_apiresponse', null, 'HTTP ' . $httpcode . ', response is not JSON');
        }

        if (isset($response['ex'])) {
            $message = is_array($response['ex']) && isset($response['ex']['msg']) ? (string) $response['ex']['msg'] : '';
            throw new api_exception('error_api', $message, 'HTTP ' . $httpcode);
        }

        if ($httpcode < 200 || $httpcode >= 300) {
            throw new api_exception('error_apiresponse', null, 'HTTP ' . $httpcode);
        }

        return $response;
    }
}
