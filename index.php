<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Gráficos Meteorológicos + MQ-135</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/paho-mqtt/1.1.0/mqttws31.min.js"></script>
</head>
<body>

<h2>Gráficos Meteorológicos + Sensor MQ-135</h2>
<canvas id="grafico" width="800" height="400"></canvas>

<h3>Promedios</h3>
<p id="prom1"></p>
<p id="prom2"></p>
<p id="prom3"></p>

<h3 id="estadoMQ">Estado MQ-135: Estable</h3>

<script>
let datosTemp = [];
let datosHumedad = [];
let datosLluvia = [];
let datosMQ = [];

function promedio(arr){
    if(arr.length == 0) return 0;
    return arr.reduce((a,b)=>a+b,0)/arr.length;
}


let ctx = document.getElementById("grafico").getContext("2d");
let chart = new Chart(ctx, {
    type: 'line',
    data: {
        labels: [],
        datasets: [
            { label: "Temperatura", data: datosTemp, borderColor: "red" },
            { label: "Humedad", data: datosHumedad, borderColor: "blue" },
            { label: "Lluvia", data: datosLluvia, borderColor: "green" },
            { label: "MQ-135", data: datosMQ, borderColor: "orange" }
        ]
    },
    options: { responsive: true }
});


fetch("https://api.open-meteo.com/v1/forecast?latitude=52.52&longitude=13.41&hourly=temperature_2m,relative_humidity_2m,rain")
.then(res=>res.json())
.then(data=>{
    let hours = data.hourly.time.slice(0,24);
    chart.data.labels = hours;

    datosTemp = data.hourly.temperature_2m.slice(0,24);
    datosHumedad = data.hourly.relative_humidity_2m.slice(0,24);
    datosLluvia = data.hourly.rain.slice(0,24);

    chart.data.datasets[0].data = datosTemp;
    chart.data.datasets[1].data = datosHumedad;
    chart.data.datasets[2].data = datosLluvia;
    chart.update();

    document.getElementById("prom1").innerText = "Promedio Temperatura: "+promedio(datosTemp).toFixed(2);
    document.getElementById("prom2").innerText = "Promedio Humedad: "+promedio(datosHumedad).toFixed(2);
    document.getElementById("prom3").innerText = "Promedio Lluvia: "+promedio(datosLluvia).toFixed(2);
});


let client = new Paho.MQTT.Client("broker.emqx.io", 8083, "web_client");
client.connect({
    onSuccess: function(){
        client.subscribe("sensor/air");
    }
});

client.onMessageArrived = function(message){
    let valor = parseInt(message.payloadString);
    datosMQ.push(valor);
    if(datosMQ.length>24) datosMQ.shift(); 
    chart.data.datasets[3].data = datosMQ;
    chart.update();

    // Actualizar estado
    let estado = "Estable";
    if(valor < 300) estado="Estable";
    else if(valor < 400) estado="Regular";
    else estado="Crítico";

    document.getElementById("estadoMQ").innerText = "Estado MQ-135: "+estado;
}
</script>

</body>
</html>





