<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Migration_Add_Overdue_History_Lottery_H_w_c extends CI_Migration {

	public function up()
	{
		$this->dbforge->add_column('lottery_h_w_c', array(
			'overdue_history' => array(
				'type' => 'TEXT',
				'null' => TRUE
			)
		));
	}

	public function down()
	{
		$this->dbforge->drop_column('lottery_h_w_c', 'overdue_history');
	}
}
