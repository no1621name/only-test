
CREATE TABLE users (
    id            BIGSERIAL PRIMARY KEY,
    name          VARCHAR(30)  NOT NULL,
    phone         VARCHAR(12)  NOT NULL,
    email         VARCHAR(254) NOT NULL,
    password_hash TEXT         NOT NULL,
    created_at    TIMESTAMPTZ  NOT NULL DEFAULT now(),
    updated_at    TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE UNIQUE INDEX users_phone_uq ON users (phone);
CREATE UNIQUE INDEX users_email_lower_uq ON users (lower(email));

CREATE TABLE auth_tokens (
    id          BIGSERIAL PRIMARY KEY,
    user_id     BIGINT      NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash  CHAR(64)    NOT NULL,
    type        VARCHAR(7)  NOT NULL CHECK (type IN ('access', 'refresh')),
    expires_at  TIMESTAMPTZ NOT NULL,
    created_at  TIMESTAMPTZ NOT NULL DEFAULT now(),
    revoked_at  TIMESTAMPTZ,
    replaced_by BIGINT      REFERENCES auth_tokens(id)
);

CREATE UNIQUE INDEX auth_tokens_hash_uq ON auth_tokens (token_hash);
CREATE INDEX auth_tokens_user_idx ON auth_tokens (user_id, type);
CREATE INDEX auth_tokens_expires_idx ON auth_tokens (expires_at);

CREATE TABLE rate_limit_buckets (
    bucket            VARCHAR(300) PRIMARY KEY,
    hits              INTEGER      NOT NULL DEFAULT 0,
    window_started_at TIMESTAMPTZ  NOT NULL DEFAULT now()
);

CREATE INDEX rate_limit_window_idx ON rate_limit_buckets (window_started_at);
