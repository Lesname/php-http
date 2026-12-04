CREATE TABLE IF NOT EXISTS throttle_request (
    id BIGINT NOT NULL PRIMARY KEY GENERATED ALWAYS AS IDENTITY,

    path VARCHAR(255) NOT NULL,
    identity VARCHAR(77),
    ip VARCHAR(39) NOT NULL,

    requested_on bigint NOT NULL,
    response SMALLINT NOT NULL
);
