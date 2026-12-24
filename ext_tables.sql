# Both columns are defined here, because TYPO3 only creates them, if at least one table is enabled.
CREATE TABLE tx_visibilityschedule_period (
    record_table varchar(255) DEFAULT '' NOT NULL,
    record_uid int(11) unsigned DEFAULT '0' NOT NULL,

    KEY record (record_uid,record_table(100))
);
