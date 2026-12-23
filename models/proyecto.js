//Proyecto Modelo no difundir xd

import { tareas } from './tareas.js';

export class proyecto{
    constructor(id = null, titulo, descripcion,fechai, fechat, status = false){
        this.id = id ?? Date.now();
        this.titulo = titulo;
        this.descripcion = descripcion;
        this.fechai = fechai;
        this.fechat = fechat;
        this.status = status;
        this.tareas = [];
    }

    agregartarea(nombre, nombrep, ifecha, tfecha, peso, timeslap, status = false){
        const nuevaTarea = new tareas(nombre, ifecha, tfecha, peso, horas_esperadas);
        this.tareas.push(nuevaTarea);

        return nuevaTarea;
    }

    Resumen(){
        return {
            id: this.id,
            titulo: this.titulo,
            descripcion: this.descripcion,
            status: this.status,
            fechai: this.fechai,
            fechat: this.fechat,
            totalTareas: this.tareas.length,
            tareas: this.tareas.map(tarea => tarea.ResumenTareas()),
        };
    }

    aJSON() {
        return JSON.stringify({
            id: this.id,
            titulo: this.titulo,
            descripcion: this.descripcion,
            status: this.status,
            fechai: this.fechai,
            fechat: this.fechat,
            totalTareas: this.tareas.length,
            tareas: this.tareas.map(tarea => tarea.ResumenTareas()),
        });
    }

    async guardarEnServidor() {
        try {
            // Apunta a la carpeta de controladores
            const respuesta = await fetch('../controller/controllerproject.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: this.aJSON()
            });

            const resultado = await respuesta.json(); //A partir de aqui unicamente revisa si pasa o no
            console.log('Test de lógica - Respuesta de PHP:', resultado);
            return resultado;
        } catch (error) {
            console.error('Error en la prueba:', error);
        }
    }
    
}