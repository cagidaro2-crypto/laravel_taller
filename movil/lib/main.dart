import 'package:flutter/material.dart';
import 'package:flutter_localizations/flutter_localizations.dart';

import 'api.dart';

void main() => runApp(const TallerApp());

class TallerApp extends StatelessWidget {
  const TallerApp({super.key});
  @override
  Widget build(BuildContext context) => MaterialApp(
    title: 'Mi taller',
    debugShowCheckedModeBanner: false,
    locale: const Locale('es'),
    supportedLocales: const [Locale('es')],
    localizationsDelegates: GlobalMaterialLocalizations.delegates,
    theme: ThemeData(
      colorScheme: ColorScheme.fromSeed(seedColor: const Color(0xffa34812)),
      useMaterial3: true,
    ),
    home: const Portal(),
  );
}

class Portal extends StatefulWidget {
  const Portal({super.key});
  @override
  State<Portal> createState() => _PortalState();
}

class _PortalState extends State<Portal> {
  final api = TallerApi();
  final correo = TextEditingController(), clave = TextEditingController();
  String? nombre, error;
  bool ocupado = false;
  List<dynamic> vehiculos = [], citas = [];

  @override
  void dispose() {
    correo.dispose();
    clave.dispose();
    super.dispose();
  }

  Future<void> cargar() async {
    final panel = await api.call('panel');
    vehiculos = panel['vehiculos'];
    citas = panel['citas'];
  }

  Future<void> ejecutar(Future<void> Function() accion) async {
    if (ocupado) return;
    setState(() {
      ocupado = true;
      error = null;
    });
    try {
      await accion();
    } on ApiError catch (e) {
      if (nombre != null && [401, 403, 419].contains(e.status)) {
        salir();
        error = 'Tu sesión terminó. Vuelve a ingresar.';
      } else {
        error = e.message;
      }
    } finally {
      if (mounted) setState(() => ocupado = false);
    }
  }

  void salir() {
    api.clear();
    nombre = null;
    vehiculos = [];
    citas = [];
    clave.clear();
  }

  Future<void> reservar() async {
    final datos = await Navigator.of(context).push<Map<String, dynamic>>(
      MaterialPageRoute(builder: (_) => Reserva(vehiculos: vehiculos)),
    );
    if (datos == null || !mounted) return;
    await ejecutar(() async {
      final result = await api.call('citas', datos);
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Cita agendada · ${result['referencia']}')),
      );
      await cargar();
    });
  }

  @override
  Widget build(BuildContext context) {
    final dentro = nombre != null;
    return Scaffold(
      appBar: AppBar(
        title: const Text('Mi taller'),
        actions: dentro
            ? [
                IconButton(
                  tooltip: 'Actualizar',
                  onPressed: ocupado ? null : () => ejecutar(cargar),
                  icon: const Icon(Icons.refresh),
                ),
                IconButton(
                  tooltip: 'Cerrar sesión',
                  onPressed: ocupado
                      ? null
                      : () => ejecutar(() async {
                          await api.call('logout', {});
                          salir();
                        }),
                  icon: const Icon(Icons.logout),
                ),
              ]
            : [],
      ),
      body: SafeArea(
        child: Center(
          child: ConstrainedBox(
            constraints: const BoxConstraints(maxWidth: 540),
            child: ListView(
              padding: const EdgeInsets.all(24),
              children: [
                if (ocupado) const LinearProgressIndicator(),
                Text(
                  dentro ? 'Hola, $nombre' : 'Portal del cliente',
                  style: Theme.of(context).textTheme.headlineMedium,
                ),
                const SizedBox(height: 20),
                if (error != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 16),
                    child: Text(
                      error!,
                      style: TextStyle(
                        color: Theme.of(context).colorScheme.error,
                      ),
                    ),
                  ),
                if (!dentro) ...[
                  TextField(
                    controller: correo,
                    keyboardType: TextInputType.emailAddress,
                    decoration: const InputDecoration(
                      labelText: 'Correo electrónico',
                    ),
                  ),
                  TextField(
                    controller: clave,
                    obscureText: true,
                    decoration: const InputDecoration(labelText: 'Contraseña'),
                  ),
                  const SizedBox(height: 24),
                  FilledButton(
                    onPressed: ocupado
                        ? null
                        : () => ejecutar(() async {
                            if (correo.text.trim().isEmpty ||
                                clave.text.isEmpty)
                              throw ApiError(
                                'Completa el correo y la contraseña.',
                              );
                            nombre = await api.login(
                              correo.text.trim(),
                              clave.text,
                            );
                            clave.clear();
                            await cargar();
                          }),
                    child: const Text('Iniciar sesión'),
                  ),
                ] else ...[
                  Text(
                    'Mis vehículos',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  if (vehiculos.isEmpty && !ocupado && error == null)
                    const Text(
                      'Registra tu primer vehículo en el portal web del taller para agendar una cita.',
                    ),
                  for (final v in vehiculos)
                    Card(
                      child: ListTile(
                        leading: const Icon(Icons.directions_car_outlined),
                        title: Text(v['placa']),
                        subtitle: Text("${v['marca']} ${v['modelo']}"),
                      ),
                    ),
                  const SizedBox(height: 12),
                  FilledButton.icon(
                    onPressed: vehiculos.isEmpty || ocupado ? null : reservar,
                    icon: const Icon(Icons.calendar_month),
                    label: const Text('Agendar cita'),
                  ),
                  const SizedBox(height: 28),
                  Text(
                    'Mis citas',
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  if (citas.isEmpty && !ocupado && error == null)
                    const Text('Todavía no tienes citas.'),
                  for (final c in citas)
                    ListTile(
                      contentPadding: EdgeInsets.zero,
                      title: Text("${c['fecha']} · ${c['hora']}"),
                      subtitle: Text(
                        [
                          c['placa'],
                          c['motivo'],
                        ].whereType<String>().join(' · '),
                      ),
                      trailing: Text(c['estado']),
                    ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }
}

class Reserva extends StatefulWidget {
  final List<dynamic> vehiculos;
  const Reserva({super.key, required this.vehiculos});
  @override
  State<Reserva> createState() => _ReservaState();
}

class _ReservaState extends State<Reserva> {
  late int vehiculo = widget.vehiculos.first['id_vehiculo'];
  DateTime? fecha;
  TimeOfDay? hora;
  final motivo = TextEditingController();
  @override
  void dispose() {
    motivo.dispose();
    super.dispose();
  }

  String dos(int n) => n.toString().padLeft(2, '0');
  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: const Text('Agendar cita')),
    body: ListView(
      padding: const EdgeInsets.all(24),
      children: [
        DropdownButtonFormField<int>(
          initialValue: vehiculo,
          decoration: const InputDecoration(labelText: 'Vehículo'),
          items: [
            for (final v in widget.vehiculos)
              DropdownMenuItem<int>(
                value: v['id_vehiculo'],
                child: Text(v['placa']),
              ),
          ],
          onChanged: (v) {
            if (v != null) setState(() => vehiculo = v);
          },
        ),
        const SizedBox(height: 16),
        ListTile(
          leading: const Icon(Icons.today),
          title: Text(
            fecha == null
                ? 'Seleccionar fecha'
                : MaterialLocalizations.of(context).formatMediumDate(fecha!),
          ),
          onTap: () async {
            final hoy = DateTime.now().toUtc().subtract(
              const Duration(hours: 5),
            );
            final dia = DateTime(hoy.year, hoy.month, hoy.day);
            final v = await showDatePicker(
              context: context,
              initialDate: fecha ?? dia,
              firstDate: dia,
              lastDate: DateTime(dia.year + 5),
            );
            if (mounted && v != null) setState(() => fecha = v);
          },
        ),
        ListTile(
          leading: const Icon(Icons.schedule),
          title: Text(hora?.format(context) ?? 'Seleccionar hora'),
          subtitle: const Text('Hora del taller en Colombia'),
          onTap: () async {
            final v = await showTimePicker(
              context: context,
              initialTime: hora ?? const TimeOfDay(hour: 8, minute: 0),
            );
            if (mounted && v != null) setState(() => hora = v);
          },
        ),
        TextField(
          controller: motivo,
          maxLength: 255,
          decoration: const InputDecoration(labelText: 'Motivo (opcional)'),
        ),
        const SizedBox(height: 24),
        FilledButton(
          onPressed: fecha == null || hora == null
              ? null
              : () => Navigator.pop(context, {
                  'id_vehiculo': vehiculo,
                  'fecha':
                      '${fecha!.year}-${dos(fecha!.month)}-${dos(fecha!.day)}',
                  'hora': '${dos(hora!.hour)}:${dos(hora!.minute)}',
                  'motivo': motivo.text.trim(),
                }),
          child: const Text('Confirmar cita'),
        ),
      ],
    ),
  );
}
