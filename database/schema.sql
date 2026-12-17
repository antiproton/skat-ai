-- Projekt: Web Skat AI
-- Erstellungsdatum: 17.12.2026
-- Letzte Bearbeitung: 17.12.2026
-- Version: 0.9.8.0
-- Ersteller: ChatGPT / Dr. R. Urban
-- Lizenz: MIT
-- In der bereits ausgewählten Projektdatenbank ausführen.
-- Keine globalen Rechte und keine destruktiven Migrationen.
CREATE TABLE IF NOT EXISTS strategies (
    id SMALLINT UNSIGNED PRIMARY KEY,
    code VARCHAR(64) NOT NULL UNIQUE,
    generation INT UNSIGNED NOT NULL,
    description VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS players (
    id BIGINT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    code VARCHAR(64) NOT NULL UNIQUE,
    display_name VARCHAR(100) NOT NULL,
    kind ENUM('human','bot') NOT NULL,
    strategy_id SMALLINT UNSIGNED NULL,
    FOREIGN KEY (strategy_id) REFERENCES strategies(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS bot_ratings (
    player_id BIGINT UNSIGNED PRIMARY KEY,
    elo DECIMAL(10,4) NOT NULL DEFAULT 1000,
    games_played INT UNSIGNED NOT NULL DEFAULT 0,
    wins INT UNSIGNED NOT NULL DEFAULT 0,
    losses INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (player_id) REFERENCES players(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS games (
    id CHAR(24) CHARACTER SET ascii PRIMARY KEY,
    program_version VARCHAR(32) NOT NULL,
    mode VARCHAR(16) NULL,
    declarer TINYINT UNSIGNED NULL,
    bid SMALLINT UNSIGNED NOT NULL,
    score INT NULL,
    protocol_json LONGTEXT NOT NULL CHECK (JSON_VALID(protocol_json)),
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX games_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS elo_history (
    game_id CHAR(24) CHARACTER SET ascii NOT NULL,
    player_id BIGINT UNSIGNED NOT NULL,
    rating_before DECIMAL(10,4) NOT NULL,
    rating_after DECIMAL(10,4) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (game_id, player_id),
    FOREIGN KEY (game_id) REFERENCES games(id),
    FOREIGN KEY (player_id) REFERENCES players(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT INTO strategies (id,code,generation,description)
VALUES (1,'random-legal',0,'Regelkonforme Zufallsstrategie')
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO players (code,display_name,kind,strategy_id)
VALUES ('bot-1','Bot 1','bot',1),('bot-2','Bot 2','bot',1),('bot-3','Bot 3','bot',1)
ON DUPLICATE KEY UPDATE id=id;

INSERT INTO bot_ratings (player_id,elo)
SELECT id,1000 FROM players WHERE code IN ('bot-1','bot-2','bot-3')
ON DUPLICATE KEY UPDATE elo=bot_ratings.elo;
