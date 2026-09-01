<?php 
	
	class Login
	
	{

		public function Restaurar_Password($usuario,$contrasena){

			$model = new LoginModel();
			$model->Restaurar_Password($usuario,$contrasena);
			
		}

		public function Login_Usuario($usuario,$contrasena){

			$model = new LoginModel();
			$model->Login_Usuario($usuario,$contrasena);
			
		}

		
	}
		
 ?>
