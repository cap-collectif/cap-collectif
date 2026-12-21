<?php

namespace Application\Migrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
class Version20150427184111 extends AbstractMigration
{
    protected $steps;
    protected $types;
    protected $consultationAbstractSteps;
    protected $consultationTypeOpinionTypes;
    protected $opinions;

    public function preUp(Schema $schema): void
    {
        $this->steps = $this->connection->fetchAllAssociative(query: 'SELECT * FROM step');
        $this->types = $this->connection->fetchAllAssociative(query: 'SELECT * FROM consultation_types');
        $this->consultationTypeOpinionTypes = $this->connection->fetchAllAssociative(
            query: 'SELECT * FROM consultation_type_types'
        );
        $this->opinions = $this->connection->fetchAllAssociative(query: 'SELECT * FROM opinion');

        foreach ($this->steps as &$step) {
            switch ($step['type']) {
                case 0:
                    $step['step_type'] = 'other';

                    break;

                case 1:
                    $step['step_type'] = 'consultation';

                    break;

                case 2:
                    $step['step_type'] = 'presentation';

                    break;

                default:
                    exit('unknown step type for step : ' . $step['id']);
            }
        }

        foreach ($this->types as &$type) {
            unset($step);
            foreach ($this->steps as &$step) {
                if (
                    $step['consultation_id'] === $type['consultation_id']
                    && 'consultation' === $step['step_type']
                ) {
                    $type['step_id'] = $step['id'];
                }
            }
        }

        foreach ($this->opinions as &$opinion) {
            unset($step);
            foreach ($this->steps as &$step) {
                if (
                    $step['consultation_id'] === $opinion['Consultation_id']
                    && 'consultation' === $step['step_type']
                ) {
                    $opinion['step_id'] = $step['id'];
                }
            }
        }
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE consultationstep_opiniontypes (consultationstep_id INT NOT NULL, opiniontype_id INT NOT NULL, INDEX IDX_4D642691562C6E32 (consultationstep_id), INDEX IDX_4D64269135365590 (opiniontype_id), PRIMARY KEY(consultationstep_id, opiniontype_id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'CREATE TABLE consultation_abstractstep (id INT AUTO_INCREMENT NOT NULL, consultation_id INT NOT NULL, step_id INT NOT NULL, position INT NOT NULL, INDEX IDX_1064E18E62FF6CDF (consultation_id), UNIQUE INDEX UNIQ_1064E18E73B21E9C (step_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'CREATE TABLE consultationtype_opiniontypes (consultationtype_id INT NOT NULL, opiniontype_id INT NOT NULL, INDEX IDX_93E37484E0D2FC3D (consultationtype_id), INDEX IDX_93E3748435365590 (opiniontype_id), PRIMARY KEY(consultationtype_id, opiniontype_id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultationstep_opiniontypes ADD CONSTRAINT FK_4D642691562C6E32 FOREIGN KEY (consultationstep_id) REFERENCES step (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultationstep_opiniontypes ADD CONSTRAINT FK_4D64269135365590 FOREIGN KEY (opiniontype_id) REFERENCES opinion_type (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_abstractstep ADD CONSTRAINT FK_1064E18E62FF6CDF FOREIGN KEY (consultation_id) REFERENCES consultation (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_abstractstep ADD CONSTRAINT FK_1064E18E73B21E9C FOREIGN KEY (step_id) REFERENCES step (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultationtype_opiniontypes ADD CONSTRAINT FK_93E37484E0D2FC3D FOREIGN KEY (consultationtype_id) REFERENCES consultation_type (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultationtype_opiniontypes ADD CONSTRAINT FK_93E3748435365590 FOREIGN KEY (opiniontype_id) REFERENCES opinion_type (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'DROP TABLE consultation_type_types');
        $this->addSql(sql: 'DROP TABLE consultation_types');
        $this->addSql(sql: 'ALTER TABLE opinion DROP FOREIGN KEY FK_AB02B027EA3A5241');
        $this->addSql(sql: 'DROP INDEX IDX_AB02B027EA3A5241 ON opinion');
        $this->addSql(sql: 'ALTER TABLE opinion DROP consultation_id');
        $this->addSql(sql: 'ALTER TABLE opinion ADD step_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE opinion ADD CONSTRAINT FK_AB02B02773B21E9C FOREIGN KEY (step_id) REFERENCES step (id)'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_AB02B02773B21E9C ON opinion (step_id)');
        $this->addSql(sql: 'ALTER TABLE step DROP FOREIGN KEY FK_43B9FE3C62FF6CDF');
        $this->addSql(sql: 'DROP INDEX IDX_43B9FE3C62FF6CDF ON step');
        $this->addSql(
            sql: 'ALTER TABLE step ADD step_type VARCHAR(255) NOT NULL, ADD trashed_opinion_count INT DEFAULT NULL, ADD argument_count INT DEFAULT NULL, ADD trashed_argument_count INT DEFAULT NULL, ADD sources_count INT DEFAULT NULL, ADD trashed_sources_count INT DEFAULT NULL, DROP position, DROP type, CHANGE consultation_id opinion_count INT DEFAULT NULL'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation DROP opinion_count, DROP trashed_opinion_count, DROP argument_count, DROP trashed_argument_count, DROP sources_count, DROP trashed_sources_count'
        );
    }

    public function postUp(Schema $schema): void
    {
        foreach ($this->steps as $step) {
            if (null != $step['consultation_id']) {
                $this->connection->insert(table: 'consultation_abstractstep', data: [
                    'consultation_id' => $step['consultation_id'],
                    'step_id' => $step['id'],
                    'position' => $step['position'],
                ]);
            }
            $this->connection->update(
                table: 'step',
                data: ['step_type' => $step['step_type']],
                criteria: ['id' => $step['id']]
            );
        }

        foreach ($this->types as $type) {
            if (isset($type['step_id'])) {
                $this->connection->insert(table: 'consultationstep_opiniontypes', data: [
                    'consultationstep_id' => $type['step_id'],
                    'opiniontype_id' => $type['opiniontype_id'],
                ]);
            } else {
                $this->connection->delete(table: 'consultationstep_opiniontypes', criteria: [
                    'consultationstep_id' => $type['consultation_id'],
                    'opiniontype_id' => $type['opiniontype_id'],
                ]);
            }
        }

        foreach ($this->opinions as $opinion) {
            if (isset($opinion['step_id'])) {
                $this->connection->update(
                    table: 'opinion',
                    data: ['step_id' => $opinion['step_id']],
                    criteria: ['id' => $opinion['id']]
                );
            } else {
                $this->connection->delete(table: 'opinion', criteria: ['id' => $opinion['id']]);
            }
        }

        foreach ($this->consultationTypeOpinionTypes as $ctot) {
            $this->connection->insert(table: 'consultationtype_opiniontypes', data: [
                'consultationtype_id' => $ctot['consultationtype_id'],
                'opiniontype_id' => $ctot['opiniontype_id'],
            ]);
        }
    }

    public function preDown(Schema $schema): void
    {
        $this->steps = $this->connection->fetchAllAssociative(query: 'SELECT * FROM step');
        $this->consultationAbstractSteps = $this->connection->fetchAllAssociative(
            query: 'SELECT * FROM consultation_abstractstep'
        );
        $this->types = $this->connection->fetchAllAssociative(
            query: 'SELECT * FROM consultationstep_opiniontypes'
        );
        $this->consultationTypeOpinionTypes = $this->connection->fetchAllAssociative(
            query: 'SELECT * FROM consultationtype_opiniontypes'
        );
        $this->opinions = $this->connection->fetchAllAssociative(query: 'SELECT * FROM opinion');

        foreach ($this->steps as &$step) {
            switch ($step['step_type']) {
                case 'other':
                    $step['type'] = 0;

                    break;

                case 'consultation':
                    $step['type'] = 1;

                    break;

                case 'presentation':
                    $step['type'] = 2;

                    break;

                default:
                    exit('unknown step type for step : ' . $step['id']);
            }
        }

        foreach ($this->consultationAbstractSteps as &$cas) {
            unset($step);
            foreach ($this->steps as &$step) {
                if ($step['id'] === $cas['step_id']) {
                    $step['consultation_id'] = $cas['consultation_id'];
                    $step['position'] = $cas['position'];
                }
            }
        }

        foreach ($this->types as &$type) {
            unset($step);
            foreach ($this->steps as &$step) {
                if ($step['id'] === $type['consultationstep_id']) {
                    $type['consultation_id'] = $step['consultation_id'];
                }
            }
        }

        foreach ($this->opinions as &$opinion) {
            unset($step);
            foreach ($this->steps as &$step) {
                if ($step['id'] === $opinion['step_id']) {
                    $opinion['Consultation_id'] = $step['consultation_id'];
                }
            }
        }
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->abortIf(
            condition: 'mysql' != $this->connection->getDatabasePlatform()->getName(),
            message: 'Migration can only be executed safely on \'mysql\'.'
        );

        $this->addSql(
            sql: 'CREATE TABLE consultation_type_types (consultationtype_id INT NOT NULL, opiniontype_id INT NOT NULL, INDEX IDX_69F48B0AE0D2FC3D (consultationtype_id), INDEX IDX_69F48B0A35365590 (opiniontype_id), PRIMARY KEY(consultationtype_id, opiniontype_id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'CREATE TABLE consultation_types (consultation_id INT NOT NULL, opiniontype_id INT NOT NULL, INDEX IDX_22AA6B1E62FF6CDF (consultation_id), INDEX IDX_22AA6B1E35365590 (opiniontype_id), PRIMARY KEY(consultation_id, opiniontype_id)) DEFAULT CHARACTER SET utf8 COLLATE utf8_unicode_ci ENGINE = InnoDB'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_type_types ADD CONSTRAINT FK_69F48B0A35365590 FOREIGN KEY (opiniontype_id) REFERENCES opinion_type (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_type_types ADD CONSTRAINT FK_69F48B0AE0D2FC3D FOREIGN KEY (consultationtype_id) REFERENCES consultation_type (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_types ADD CONSTRAINT FK_22AA6B1E35365590 FOREIGN KEY (opiniontype_id) REFERENCES opinion_type (id) ON DELETE CASCADE'
        );
        $this->addSql(
            sql: 'ALTER TABLE consultation_types ADD CONSTRAINT FK_22AA6B1E62FF6CDF FOREIGN KEY (consultation_id) REFERENCES consultation (id) ON DELETE CASCADE'
        );
        $this->addSql(sql: 'DROP TABLE consultationstep_opiniontypes');
        $this->addSql(sql: 'DROP TABLE consultation_abstractstep');
        $this->addSql(sql: 'DROP TABLE consultationtype_opiniontypes');
        $this->addSql(
            sql: 'ALTER TABLE consultation ADD opinion_count INT NOT NULL, ADD trashed_opinion_count INT NOT NULL, ADD argument_count INT NOT NULL, ADD trashed_argument_count INT NOT NULL, ADD sources_count INT NOT NULL, ADD trashed_sources_count INT NOT NULL'
        );
        $this->addSql(sql: 'ALTER TABLE opinion DROP FOREIGN KEY FK_AB02B02773B21E9C');
        $this->addSql(sql: 'DROP INDEX IDX_AB02B02773B21E9C ON opinion');
        $this->addSql(sql: 'ALTER TABLE opinion DROP step_id');
        $this->addSql(sql: 'ALTER TABLE opinion ADD Consultation_id INT DEFAULT NULL');
        $this->addSql(
            sql: 'ALTER TABLE opinion ADD CONSTRAINT FK_AB02B027EA3A5241 FOREIGN KEY (Consultation_id) REFERENCES consultation (id)'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_AB02B027EA3A5241 ON opinion (Consultation_id)');
        $this->addSql(
            sql: 'ALTER TABLE step ADD consultation_id INT DEFAULT NULL, ADD position INT NOT NULL, ADD type INT NOT NULL, DROP step_type, DROP opinion_count, DROP trashed_opinion_count, DROP argument_count, DROP trashed_argument_count, DROP sources_count, DROP trashed_sources_count'
        );
        $this->addSql(
            sql: 'ALTER TABLE step ADD CONSTRAINT FK_43B9FE3C62FF6CDF FOREIGN KEY (consultation_id) REFERENCES consultation (id)'
        );
        $this->addSql(sql: 'CREATE INDEX IDX_43B9FE3C62FF6CDF ON step (consultation_id)');
    }

    public function postDown(Schema $schema): void
    {
        foreach ($this->steps as $step) {
            if (isset($step['consultation_id'])) {
                $this->connection->update(
                    table: 'step',
                    data: [
                        'type' => $step['type'],
                        'position' => $step['position'],
                        'consultation_id' => $step['consultation_id'],
                    ],
                    criteria: ['id' => $step['id']]
                );
            } else {
                $this->connection->delete(table: 'step', criteria: ['id' => $step['id']]);
            }
        }

        foreach ($this->types as $type) {
            $this->connection->insert(table: 'consultation_types', data: [
                'consultation_id' => $type['consultation_id'],
                'opiniontype_id' => $type['opiniontype_id'],
            ]);
        }

        foreach ($this->opinions as $opinion) {
            $this->connection->update(
                table: 'opinion',
                data: ['Consultation_id' => $opinion['Consultation_id']],
                criteria: ['id' => $opinion['id']]
            );
        }

        foreach ($this->consultationTypeOpinionTypes as $ctot) {
            $this->connection->insert(table: 'consultation_type_types', data: [
                'consultationtype_id' => $ctot['consultationtype_id'],
                'opiniontype_id' => $ctot['opiniontype_id'],
            ]);
        }
    }
}
