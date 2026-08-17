<template>
    <div class="columns is-multiline is-mobile cards-container">
        <div class="column is-12-mobile is-4-tablet is-4-desktop" v-for="(item,index) in totales" :key="index">
            <div class="box glass dashboard-card premium-card">
                <div class="is-flex is-align-items-center">
                    <div class="card-icon-container mr-4 shadow-accent" :class="item.clase">
                        <b-icon :icon="item.icono" size="is-medium"></b-icon>
                    </div>
                    <div class="card-data">
                        <p class="is-size-7 has-text-weight-semibold is-uppercase letter-spacing-1 has-text-grey-light mb-1">{{ item.nombre }}</p>
                        <h2 class="title is-size-3-desktop is-size-4-tablet is-size-4-mobile mb-0">{{ item.total }}</h2>
                    </div>
                </div>
                <div class="card-decoration" :class="item.clase"></div>
            </div>
        </div>
    </div>
</template>

<script>
export default {
    name: "CartasTotales",
    props: ["totales"]
}
</script>

<style scoped>
.letter-spacing-1 {
    letter-spacing: 0.1em;
}

.premium-card {
    position: relative;
    overflow: hidden;
    height: 100%;
    transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) !important;
}

.premium-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04) !important;
}

.card-icon-container {
    width: 60px !important;
    height: 60px !important;
    min-width: 60px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.3s ease;
}

@media screen and (max-width: 768px) {
    .card-icon-container {
        width: 48px !important;
        height: 48px !important;
        min-width: 48px;
    }
    
    .premium-card {
        padding: 1rem !important;
    }
}

.premium-card:hover .card-icon-container {
    transform: rotate(-10deg) scale(1.1);
}

.card-decoration {
    position: absolute;
    bottom: -15px;
    right: -15px;
    width: 80px;
    height: 80px;
    border-radius: 50%;
    opacity: 0.05;
    background: currentColor;
    filter: blur(20px);
}

.shadow-accent.has-text-success { box-shadow: 0 10px 15px -3px rgba(16, 185, 129, 0.3); }
.shadow-accent.has-text-primary { box-shadow: 0 10px 15px -3px rgba(99, 102, 241, 0.3); }
.shadow-accent.has-text-info { box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3); }
.shadow-accent.has-text-danger { box-shadow: 0 10px 15px -3px rgba(239, 68, 68, 0.3); }
.shadow-accent.has-text-dark { box-shadow: 0 10px 15px -3px rgba(30, 41, 59, 0.3); }
</style>