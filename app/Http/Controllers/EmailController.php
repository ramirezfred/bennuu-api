<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

use App\Http\Requests;
use App\Http\Controllers\Controller;

use Mail;
use Session;
use Redirect;
use Swift_SmtpTransport;
use Swift_Mailer;

class EmailController extends Controller
{

    public function reciboTransferencia(Request $request)
    {

        $pathToFile = $request->input('imagen');
        $email_user = $request->input('email');
        
        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.goopy.app', 465, 'ssl');
        $transport->setUsername('hola@goopy.app');
        $transport->setPassword('BEK2fTNnx%q[');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Transferencia recibida';

        $correo = 'tonii.jaam@gmail.com';
        //$correo = 'ramirez.fred@hotmail.com';
        //$correo = 'ramirez.fred016@gmail.com';

        $data = array(
            'usuario' => $email_user,
        );

        //Enviamos el correo 
        Mail::send('emails/transferencia', $data, function($msj) use ($correo,$subject,$pathToFile){
            $msj->subject($subject);
            $msj->to($correo);
            $msj->attach($pathToFile);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }

    public function saldoProveedores(Request $request)
    {

        //Api_1 = Envios Perros
        //Api_2 = Mi Envio
        //Api_3 = Envios Express
        //Api_3 = Emissary
        $balance = \App\Sistema::all();
       
        // Backup your default mailer
        $backup = Mail::getSwiftMailer();

        // Setup your gmail mailer
        $transport = Swift_SmtpTransport::newInstance('mail.goopy.app', 465, 'ssl');
        $transport->setUsername('hola@goopy.app');
        $transport->setPassword('BEK2fTNnx%q[');

        $gmail = new Swift_Mailer($transport);

        // Set the mailer as gmail
        Mail::setSwiftMailer($gmail);

        $subject = 'Estado de Saldos';

        $correo = 'tonii.jaam@gmail.com';
        //$correo = 'ramirez.fred@hotmail.com';
        //$correo = 'ramirez.fred016@gmail.com';

        $data = array(
            'envios_perros' => $balance[0]->saldo,
            'mi_envio' => $balance[1]->saldo,
            'envioexpress' => $balance[2]->saldo,
            'emissary' => $balance[3]->saldo,
        );

        //Enviamos el correo 
        Mail::send('emails/saldo_proveedores', $data, function($msj) use ($correo,$subject){
            $msj->subject($subject);
            $msj->to($correo);
        });

        // Restore your original mailer
        Mail::setSwiftMailer($backup);

        return 0;

    }
}
