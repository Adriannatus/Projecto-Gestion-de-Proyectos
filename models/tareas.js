export class tareas{
    constructor (nombre, nombrep, ifecha, tfecha, peso, timeslap, status = false, projectId = null){
        this.id = Date.now();
        this.nombre = nombre;
        this.nombrep =  nombrep;
        this.ifecha = ifecha;
        this.tfecha = tfecha;
        this.peso = peso;
        this.timeslap = timeslap;
        this.status = false;
        this.project_id = projectId;
    }

    terminartarea(){
        this.status = true;
        this.tfecha = Date.now();
    }

    ResumenTareas(){
        return {
            id: this.id,
            nombre: this.nombre,
            nombrep: this.nombrep,
            ifecha: this.ifecha,
            tfecha: this.tfecha,
            peso: this.peso,
            timeslap: this.timeslap,
            status: this.status,
        };
    }

    aJSON() {
        return JSON.stringify({
            id: this.id,
            nombre: this.nombre,
            nombrep: this.nombrep,
            ifecha: this.ifecha,
            tfecha: this.tfecha,
            peso: this.peso,
            timeslap: this.timeslap,
            status: this.status,
            project_id: this.project_id
        });
    }

    async guardarEnServidor() {
        try {
            // Apunta a la carpeta de controladores
            const respuesta = await fetch('../controller/controllertarea.php', {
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