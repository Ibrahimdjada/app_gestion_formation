<?php

declare(strict_types=1);

namespace DoctrineMigrations;

use Doctrine\DBAL\Schema\Schema;
use Doctrine\Migrations\AbstractMigration;

/**
 * Auto-generated Migration: Please modify to your needs!
 */
final class Version20251213110303 extends AbstractMigration
{
    public function getDescription(): string
    {
        return '';
    }

    public function up(Schema $schema): void
    {
        // this up() migration is auto-generated, please modify it to your needs
        $this->addSql('CREATE TABLE evaluation (id INT AUTO_INCREMENT NOT NULL, created_by_eval_id INT DEFAULT NULL, updated_by_eval_id INT DEFAULT NULL, formation_id INT DEFAULT NULL, inscription_id INT DEFAULT NULL, type VARCHAR(255) NOT NULL, date_eval DATE NOT NULL, created_at_eval DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_eval DATETIME DEFAULT NULL, deleted_at_eval DATETIME DEFAULT NULL, INDEX IDX_1323A575F4DA684 (created_by_eval_id), INDEX IDX_1323A57555C6474F (updated_by_eval_id), INDEX IDX_1323A5755200282E (formation_id), INDEX IDX_1323A5755DAC5993 (inscription_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE formation (id INT AUTO_INCREMENT NOT NULL, created_by_form_id INT DEFAULT NULL, updated_by_form_id INT DEFAULT NULL, user_form_id INT NOT NULL, titre VARCHAR(255) NOT NULL, description VARCHAR(255) DEFAULT NULL, date_debut DATE NOT NULL, date_fin DATE NOT NULL, tarif DOUBLE PRECISION NOT NULL, statut VARCHAR(255) NOT NULL, created_at_form DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_form DATETIME DEFAULT NULL, deleted_at_form DATETIME DEFAULT NULL, INDEX IDX_404021BF8580657D (created_by_form_id), INDEX IDX_404021BFDF0B84B6 (updated_by_form_id), INDEX IDX_404021BF7FB8577 (user_form_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE inscription (id INT AUTO_INCREMENT NOT NULL, created_by_insc_id INT DEFAULT NULL, updated_by_insc_id INT DEFAULT NULL, formation_id INT NOT NULL, apprenant_id INT NOT NULL, date_insc DATE NOT NULL, statut_insc VARCHAR(255) NOT NULL, created_at_insc DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_insc DATETIME DEFAULT NULL, deleted_at_insc DATETIME DEFAULT NULL, numero_insc VARCHAR(50) DEFAULT NULL, UNIQUE INDEX UNIQ_5E90F6D6A0BAEAC1 (numero_insc), INDEX IDX_5E90F6D6652B98B2 (created_by_insc_id), INDEX IDX_5E90F6D63FA07979 (updated_by_insc_id), INDEX IDX_5E90F6D65200282E (formation_id), INDEX IDX_5E90F6D6C5697D6D (apprenant_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE module (id INT AUTO_INCREMENT NOT NULL, formation_id INT NOT NULL, created_by_mod_id INT DEFAULT NULL, updated_by_mod_id INT DEFAULT NULL, titre_mod VARCHAR(255) NOT NULL, ordre INT NOT NULL, date_debut_mod DATE NOT NULL, date_fin_mod DATE NOT NULL, created_at_mod DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_mod DATETIME DEFAULT NULL, deleted_at_mod DATETIME DEFAULT NULL, INDEX IDX_C2426285200282E (formation_id), INDEX IDX_C24262825C8F1A6 (created_by_mod_id), INDEX IDX_C242628ABF62158 (updated_by_mod_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE note (id INT AUTO_INCREMENT NOT NULL, created_by_note_id INT DEFAULT NULL, updated_by_note_id INT DEFAULT NULL, evaluation_id INT DEFAULT NULL, apprenant_id INT NOT NULL, formateur_id INT DEFAULT NULL, valeur DOUBLE PRECISION NOT NULL, appreciation VARCHAR(255) NOT NULL, commentaire VARCHAR(255) DEFAULT NULL, created_at_note DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_note DATETIME DEFAULT NULL, deleted_at_note DATETIME DEFAULT NULL, INDEX IDX_CFBDFA14FC9BF655 (created_by_note_id), INDEX IDX_CFBDFA14A610179E (updated_by_note_id), INDEX IDX_CFBDFA14456C5646 (evaluation_id), INDEX IDX_CFBDFA14C5697D6D (apprenant_id), INDEX IDX_CFBDFA14155D8F51 (formateur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE paiement (id INT AUTO_INCREMENT NOT NULL, created_by_paie_id INT DEFAULT NULL, updated_by_paie_id INT DEFAULT NULL, inscription_id INT DEFAULT NULL, moyen VARCHAR(255) NOT NULL, date_paiement DATE NOT NULL, statut_paiement VARCHAR(255) NOT NULL, numero_paiement VARCHAR(50) DEFAULT NULL, created_at_paie DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_paie DATETIME DEFAULT NULL, deleted_at_paie DATETIME DEFAULT NULL, avance DOUBLE PRECISION DEFAULT NULL, reste DOUBLE PRECISION DEFAULT NULL, reliquat DOUBLE PRECISION DEFAULT NULL, UNIQUE INDEX UNIQ_B1DC7A1E10CBBD7E (numero_paiement), INDEX IDX_B1DC7A1E69002385 (created_by_paie_id), INDEX IDX_B1DC7A1E338BC24E (updated_by_paie_id), INDEX IDX_B1DC7A1E5DAC5993 (inscription_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE progression (id INT AUTO_INCREMENT NOT NULL, created_by_prog_id INT DEFAULT NULL, updated_by_prog_id INT DEFAULT NULL, module_id INT NOT NULL, module_terminer TINYINT(1) NOT NULL, date_validation DATE NOT NULL, created_at_prog DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_prog DATETIME DEFAULT NULL, deleted_at_prog DATETIME DEFAULT NULL, INDEX IDX_D5B25073C90B6E9B (created_by_prog_id), INDEX IDX_D5B2507393808F50 (updated_by_prog_id), INDEX IDX_D5B25073AFC2B591 (module_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE support_cours (id INT AUTO_INCREMENT NOT NULL, created_by_sup_cour_id INT DEFAULT NULL, updated_by_sup_cour_id INT DEFAULT NULL, module_id INT NOT NULL, formateur_id INT DEFAULT NULL, titre_support VARCHAR(255) NOT NULL, fichier_support VARCHAR(255) NOT NULL, created_at_sup_cour DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_sup_cour DATETIME DEFAULT NULL, deleted_at_sup_cour DATETIME DEFAULT NULL, INDEX IDX_F709A44EA43A260 (created_by_sup_cour_id), INDEX IDX_F709A44B0E6889A (updated_by_sup_cour_id), INDEX IDX_F709A44AFC2B591 (module_id), INDEX IDX_F709A44155D8F51 (formateur_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE ticket_support (id INT AUTO_INCREMENT NOT NULL, created_by_tick_id INT DEFAULT NULL, updated_by_tick_id INT DEFAULT NULL, apprenant_id INT NOT NULL, type_tick VARCHAR(255) NOT NULL, desc_tick VARCHAR(255) NOT NULL, statut_tick VARCHAR(255) NOT NULL, fichier_tick VARCHAR(255) DEFAULT NULL, created_at_tick DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at_tick DATETIME DEFAULT NULL, deleted_at_tick DATETIME DEFAULT NULL, INDEX IDX_8CC8B2F7DB73EA69 (created_by_tick_id), INDEX IDX_8CC8B2F781F80BA2 (updated_by_tick_id), INDEX IDX_8CC8B2F7C5697D6D (apprenant_id), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE user (id INT AUTO_INCREMENT NOT NULL, email VARCHAR(180) NOT NULL, roles JSON NOT NULL COMMENT \'(DC2Type:json)\', password VARCHAR(255) NOT NULL, first_name VARCHAR(255) NOT NULL, last_name VARCHAR(255) NOT NULL, telephone VARCHAR(255) NOT NULL, adresse VARCHAR(255) NOT NULL, is_super TINYINT(1) NOT NULL, is_admin TINYINT(1) NOT NULL, is_formateur TINYINT(1) NOT NULL, is_apprenant TINYINT(1) NOT NULL, is_responsable_fin TINYINT(1) NOT NULL, is_active TINYINT(1) NOT NULL, specialite VARCHAR(255) DEFAULT NULL, code_financier VARCHAR(255) DEFAULT NULL, matricule VARCHAR(255) DEFAULT NULL, permissions JSON DEFAULT NULL COMMENT \'(DC2Type:json)\', created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', updated_at DATETIME DEFAULT NULL, deleted_at DATETIME DEFAULT NULL, UNIQUE INDEX UNIQ_8D93D649450FF010 (telephone), UNIQUE INDEX UNIQ_8D93D6495CA62AF3 (code_financier), UNIQUE INDEX UNIQ_8D93D64912B2DC9C (matricule), UNIQUE INDEX UNIQ_IDENTIFIER_EMAIL (email), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('CREATE TABLE messenger_messages (id BIGINT AUTO_INCREMENT NOT NULL, body LONGTEXT NOT NULL, headers LONGTEXT NOT NULL, queue_name VARCHAR(190) NOT NULL, created_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', available_at DATETIME NOT NULL COMMENT \'(DC2Type:datetime_immutable)\', delivered_at DATETIME DEFAULT NULL COMMENT \'(DC2Type:datetime_immutable)\', INDEX IDX_75EA56E0FB7336F0 (queue_name), INDEX IDX_75EA56E0E3BD61CE (available_at), INDEX IDX_75EA56E016BA31DB (delivered_at), PRIMARY KEY(id)) DEFAULT CHARACTER SET utf8mb4 COLLATE `utf8mb4_unicode_ci` ENGINE = InnoDB');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A575F4DA684 FOREIGN KEY (created_by_eval_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A57555C6474F FOREIGN KEY (updated_by_eval_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A5755200282E FOREIGN KEY (formation_id) REFERENCES formation (id)');
        $this->addSql('ALTER TABLE evaluation ADD CONSTRAINT FK_1323A5755DAC5993 FOREIGN KEY (inscription_id) REFERENCES inscription (id)');
        $this->addSql('ALTER TABLE formation ADD CONSTRAINT FK_404021BF8580657D FOREIGN KEY (created_by_form_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE formation ADD CONSTRAINT FK_404021BFDF0B84B6 FOREIGN KEY (updated_by_form_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE formation ADD CONSTRAINT FK_404021BF7FB8577 FOREIGN KEY (user_form_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6652B98B2 FOREIGN KEY (created_by_insc_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D63FA07979 FOREIGN KEY (updated_by_insc_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D65200282E FOREIGN KEY (formation_id) REFERENCES formation (id)');
        $this->addSql('ALTER TABLE inscription ADD CONSTRAINT FK_5E90F6D6C5697D6D FOREIGN KEY (apprenant_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE module ADD CONSTRAINT FK_C2426285200282E FOREIGN KEY (formation_id) REFERENCES formation (id)');
        $this->addSql('ALTER TABLE module ADD CONSTRAINT FK_C24262825C8F1A6 FOREIGN KEY (created_by_mod_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE module ADD CONSTRAINT FK_C242628ABF62158 FOREIGN KEY (updated_by_mod_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14FC9BF655 FOREIGN KEY (created_by_note_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14A610179E FOREIGN KEY (updated_by_note_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14456C5646 FOREIGN KEY (evaluation_id) REFERENCES evaluation (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14C5697D6D FOREIGN KEY (apprenant_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE note ADD CONSTRAINT FK_CFBDFA14155D8F51 FOREIGN KEY (formateur_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E69002385 FOREIGN KEY (created_by_paie_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E338BC24E FOREIGN KEY (updated_by_paie_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE paiement ADD CONSTRAINT FK_B1DC7A1E5DAC5993 FOREIGN KEY (inscription_id) REFERENCES inscription (id)');
        $this->addSql('ALTER TABLE progression ADD CONSTRAINT FK_D5B25073C90B6E9B FOREIGN KEY (created_by_prog_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE progression ADD CONSTRAINT FK_D5B2507393808F50 FOREIGN KEY (updated_by_prog_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE progression ADD CONSTRAINT FK_D5B25073AFC2B591 FOREIGN KEY (module_id) REFERENCES module (id)');
        $this->addSql('ALTER TABLE support_cours ADD CONSTRAINT FK_F709A44EA43A260 FOREIGN KEY (created_by_sup_cour_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE support_cours ADD CONSTRAINT FK_F709A44B0E6889A FOREIGN KEY (updated_by_sup_cour_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE support_cours ADD CONSTRAINT FK_F709A44AFC2B591 FOREIGN KEY (module_id) REFERENCES module (id)');
        $this->addSql('ALTER TABLE support_cours ADD CONSTRAINT FK_F709A44155D8F51 FOREIGN KEY (formateur_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE ticket_support ADD CONSTRAINT FK_8CC8B2F7DB73EA69 FOREIGN KEY (created_by_tick_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE ticket_support ADD CONSTRAINT FK_8CC8B2F781F80BA2 FOREIGN KEY (updated_by_tick_id) REFERENCES user (id)');
        $this->addSql('ALTER TABLE ticket_support ADD CONSTRAINT FK_8CC8B2F7C5697D6D FOREIGN KEY (apprenant_id) REFERENCES user (id)');
    }

    public function down(Schema $schema): void
    {
        // this down() migration is auto-generated, please modify it to your needs
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A575F4DA684');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A57555C6474F');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A5755200282E');
        $this->addSql('ALTER TABLE evaluation DROP FOREIGN KEY FK_1323A5755DAC5993');
        $this->addSql('ALTER TABLE formation DROP FOREIGN KEY FK_404021BF8580657D');
        $this->addSql('ALTER TABLE formation DROP FOREIGN KEY FK_404021BFDF0B84B6');
        $this->addSql('ALTER TABLE formation DROP FOREIGN KEY FK_404021BF7FB8577');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6652B98B2');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D63FA07979');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D65200282E');
        $this->addSql('ALTER TABLE inscription DROP FOREIGN KEY FK_5E90F6D6C5697D6D');
        $this->addSql('ALTER TABLE module DROP FOREIGN KEY FK_C2426285200282E');
        $this->addSql('ALTER TABLE module DROP FOREIGN KEY FK_C24262825C8F1A6');
        $this->addSql('ALTER TABLE module DROP FOREIGN KEY FK_C242628ABF62158');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14FC9BF655');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14A610179E');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14456C5646');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14C5697D6D');
        $this->addSql('ALTER TABLE note DROP FOREIGN KEY FK_CFBDFA14155D8F51');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E69002385');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E338BC24E');
        $this->addSql('ALTER TABLE paiement DROP FOREIGN KEY FK_B1DC7A1E5DAC5993');
        $this->addSql('ALTER TABLE progression DROP FOREIGN KEY FK_D5B25073C90B6E9B');
        $this->addSql('ALTER TABLE progression DROP FOREIGN KEY FK_D5B2507393808F50');
        $this->addSql('ALTER TABLE progression DROP FOREIGN KEY FK_D5B25073AFC2B591');
        $this->addSql('ALTER TABLE support_cours DROP FOREIGN KEY FK_F709A44EA43A260');
        $this->addSql('ALTER TABLE support_cours DROP FOREIGN KEY FK_F709A44B0E6889A');
        $this->addSql('ALTER TABLE support_cours DROP FOREIGN KEY FK_F709A44AFC2B591');
        $this->addSql('ALTER TABLE support_cours DROP FOREIGN KEY FK_F709A44155D8F51');
        $this->addSql('ALTER TABLE ticket_support DROP FOREIGN KEY FK_8CC8B2F7DB73EA69');
        $this->addSql('ALTER TABLE ticket_support DROP FOREIGN KEY FK_8CC8B2F781F80BA2');
        $this->addSql('ALTER TABLE ticket_support DROP FOREIGN KEY FK_8CC8B2F7C5697D6D');
        $this->addSql('DROP TABLE evaluation');
        $this->addSql('DROP TABLE formation');
        $this->addSql('DROP TABLE inscription');
        $this->addSql('DROP TABLE module');
        $this->addSql('DROP TABLE note');
        $this->addSql('DROP TABLE paiement');
        $this->addSql('DROP TABLE progression');
        $this->addSql('DROP TABLE support_cours');
        $this->addSql('DROP TABLE ticket_support');
        $this->addSql('DROP TABLE user');
        $this->addSql('DROP TABLE messenger_messages');
    }
}
