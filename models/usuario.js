export class usuario {
    constructor(name, password, email, tipo) {
        this.id = Date.now();
        this.name = name;
        this.password = password;
        this.email = email;
        this.tipo = tipo;
    }

    aJSON() {
        return JSON.stringify({
            id: this.id,
            name: this.name,
            password: this.password,
            email: this.email,
            tipo: this.tipo
        });
    }

    async guardarEnServidor() {
        try {
            // Apunta a la carpeta de controladores
            const respuesta = await fetch('../controller/controlleruser.php', {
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