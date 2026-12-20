const rows = document.querySelectorAll(".report-table tbody tr");

const names = [];
const requests = [];
const maintenance = [];

//gets the text in each column, top 10 only
for (let i = 0; i < rows.length && i < 10; i++) {
    names.push(rows[i].cells[0].textContent);
    requests.push(rows[i].cells[1].textContent);
    maintenance.push(rows[i].cells[2].textContent);
}

const graph = document.getElementById("report-graph");

//uses chart.js library
new Chart(graph, {
    type: "bar",
    data: {
        labels: names,
        datasets: [
            {label: "Total requests", data: requests, backgroundColor: "#7a0000"},
            {label: "Sent to maintenance", data: maintenance, backgroundColor: "#c98500"}
        ]
    },
    options: {
        maintainAspectRatio: false,
        plugins: {title: {display: true, text: "Top 10 Most Requested Equipment" }},
        scales: {y: {ticks: {precision: 0 }}}
    }
});