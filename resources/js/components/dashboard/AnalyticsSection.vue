<script setup>
import ChartCard from '@/components/dashboard/ChartCard.vue';

const props = defineProps({
    charts: {
        type: Object,
        required: true
    }
});

const labels = (rows) => rows.map((row) => row.label);
const counts = (rows) => rows.map((row) => row.count);

// A bar or area chart that counts things, so the axis shows whole numbers only
const countOptions = (rows) => ({
    chart: { toolbar: { show: false } },
    dataLabels: { enabled: false },
    xaxis: { categories: labels(rows) },
    yaxis: { min: 0, max: (max) => Math.max(max, 4), labels: { formatter: (n) => (Number.isInteger(n) ? n : '') } },
    colors: ['#1976d2'],
});

const { submissions, students, enrollments } = props.charts;

const cards = [
    {
        title: 'Submissions This Week',
        type: 'bar',
        options: countOptions(submissions),
        series: [{ name: 'Submissions', data: counts(submissions) }]
    },
    {
        title: 'Students per Course',
        type: 'donut',
        options: {
            labels: labels(students),
            legend: { position: 'bottom' },
            noData: { text: 'No students yet' },
            colors: ['#1976d2', '#f47230', '#00b894', '#f2a600', '#ee7fac', '#8a8a8a'],
        },
        series: counts(students)
    },
    {
        title: 'New Enrollments per Month',
        type: 'area',
        options: countOptions(enrollments),
        series: [{ name: 'Enrollments', data: counts(enrollments) }]
    }
];
</script>

<template>
    <div class="mt-16 mb-24">
        <h2 class="text-2xl font-bold mb-6">Analytics Overview</h2>
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <ChartCard 
                v-for="chart in cards" 
                :key="chart.title"
                :title="chart.title"
                :type="chart.type"
                :options="chart.options"
                :series="chart.series"
            />
        </div>
    </div>
</template>