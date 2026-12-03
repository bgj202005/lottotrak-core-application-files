<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_Historic_Sums_Lottery_Highlights extends CI_Migration {

    public function up()
    {
        $this->dbforge->add_column('lottery_highlights', array(
            'historic_digit_sum' => array(
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => TRUE,
                'default' => NULL
            ),
            'historic_sum' => array(
                'type' => 'VARCHAR',
                'constraint' => 255,
                'null' => TRUE,
                'default' => NULL
            )
        ));
    }

    public function down()
    {
        $this->dbforge->drop_column('lottery_highlights', 'historic_sum');
        $this->dbforge->drop_column('lottery_highlights', 'historic_digit_sum');
    }
}
