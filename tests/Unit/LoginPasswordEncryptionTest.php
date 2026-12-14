
<?php

use App\Services\LoginPasswordEncryption;

beforeEach(function () {
    $this->encryption = new LoginPasswordEncryption();
});

test('it rejects an invalid encrypted password envelope', function () {
    $result = $this->encryption->decrypt('invalid-data');

    expect($result)->toBeNull();
});

test('it rejects an envelope with missing required fields', function () {
    $incompleteEnvelope = base64_encode(json_encode([
        'key' => 'sample-key',
    ]));

    $result = $this->encryption->decrypt($incompleteEnvelope);

    expect($result)->toBeNull();
});
