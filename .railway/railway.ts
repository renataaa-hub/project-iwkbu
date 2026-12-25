import { defineRailway, project, service, volume } from "railway/iac";

// Konfigurasi Railway untuk service iwkbu-app (pengganti railway.json).
// Repo ini hanya mengelola service iwkbu-app; database Postgres dan variabel
// environment tetap diatur dari dashboard Railway.
// Dokumentasi: https://docs.railway.com/infrastructure-as-code
export const partial = "iwkbu-app";

export default defineRailway(() => {
  // Volume penyimpanan file upload (Excel, bukti bayar, foto/SPK kunjungan). Jangan dihapus.
  const storage = volume("iwkbu-app-volume", { region: "asia-southeast1-eqsg3a", sizeMB: 500 });

  const iwkbuApp = service("iwkbu-app", {
    build: { buildEnvironment: "V3", builder: "DOCKERFILE", dockerfilePath: "Dockerfile" },
    healthcheck: "/up",
    healthcheckTimeout: 300,
    deploy: {
      restartPolicyType: "ON_FAILURE",
      restartPolicyMaxRetries: 5,
    },
    replicas: { "asia-southeast1-eqsg3a": 1 },
    volumeMounts: { "/app/storage/app": storage },
  });

  return project("iwkbu", {
    variables: { managed: false },
    resources: [iwkbuApp, storage],
  });
});
