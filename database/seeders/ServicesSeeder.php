<?php

namespace Database\Seeders;

use App\Enums\ServiceCategory;
use App\Models\Service;
use Illuminate\Database\Seeder;

/**
 * Seeds the service catalog from the studies/consultations already
 * described on the public marketing page (routes/web.php), so demo/dev
 * data matches what Biocor actually offers instead of invented fixtures.
 */
class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        $studies = [
            [
                'name' => 'Electrocardiograma',
                'description' => 'Registra la actividad eléctrica del corazón en pocos minutos, sin dolor ni preparación previa. Permite detectar arritmias, problemas de conducción eléctrica y señales de infarto, y suele ser el primer estudio en cualquier valoración cardiológica.',
            ],
            [
                'name' => 'Ecocardiograma doppler color',
                'description' => 'Utiliza ultrasonido para mostrar en tiempo real la estructura del corazón, el funcionamiento de sus válvulas y la dirección del flujo sanguíneo. Es clave para evaluar la fuerza de bombeo del corazón y detectar problemas valvulares o congénitos.',
            ],
            [
                'name' => 'Ecocardiograma de estrés',
                'description' => 'Combina el ecocardiograma con ejercicio controlado (o estímulo farmacológico) para observar cómo responde el corazón cuando aumenta su demanda de esfuerzo. Ayuda a detectar obstrucciones en las arterias coronarias que no se ven en reposo.',
            ],
            [
                'name' => 'Prueba de esfuerzo',
                'description' => 'Registra el electrocardiograma y la presión arterial mientras caminas en una cinta bajo esfuerzo progresivo y controlado. Se usa para evaluar la tolerancia al ejercicio, detectar enfermedad coronaria y ajustar tratamientos.',
            ],
            [
                'name' => 'Holter 24h',
                'description' => 'Un dispositivo portátil registra el ritmo cardíaco de forma continua durante 24 horas mientras realizas tu rutina normal. Permite detectar arritmias intermitentes que un electrocardiograma puntual no alcanza a capturar.',
            ],
            [
                'name' => 'Mapa de presión (MAPA)',
                'description' => 'Registra automáticamente la presión arterial a intervalos regulares durante 24 horas, incluso mientras duermes. Ofrece una visión más completa que una medición aislada y ayuda a confirmar o descartar hipertensión.',
            ],
            [
                'name' => 'Control de marcapaso',
                'description' => 'Revisión periódica del funcionamiento del marcapaso o desfibrilador implantado, incluyendo el estado de la batería y su programación. Permite ajustar el dispositivo a las necesidades actuales del paciente.',
            ],
            [
                'name' => 'Tilt test',
                'description' => 'Evalúa cómo responden la frecuencia cardíaca y la presión arterial ante cambios de posición, en una camilla inclinable y bajo supervisión médica. Ayuda a identificar la causa de mareos, desmayos o episodios de pérdida de conciencia.',
            ],
            [
                'name' => 'Valoración cardiológica',
                'description' => 'Consulta integral con un cardiólogo que revisa tu historia clínica, factores de riesgo y síntomas, y define qué estudios son necesarios. Es el punto de partida recomendado para cualquier persona que quiera evaluar la salud de su corazón.',
            ],
        ];

        $consultations = [
            'Cardiología clínica',
            'Cirugía cardiovascular',
            'Arritmias y postoperatorio',
            'Endocrinología',
            'Nutrición',
        ];

        foreach ($studies as $study) {
            Service::firstOrCreate(
                ['name' => $study['name']],
                [
                    'category' => ServiceCategory::Study,
                    'description' => $study['description'],
                    'active' => true,
                ]
            );
        }

        foreach ($consultations as $name) {
            Service::firstOrCreate(
                ['name' => $name],
                [
                    'category' => ServiceCategory::Consultation,
                    'active' => true,
                ]
            );
        }
    }
}
