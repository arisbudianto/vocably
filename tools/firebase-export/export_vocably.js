#!/usr/bin/env node
/**
 * Mengekspor akun, riwayat belajar, target kata, dan bank kosakata Vocably dari Firestore
 * ke satu file JSON untuk dipindah ke MariaDB. Hanya membaca, tidak pernah menulis ke Firebase.
 *
 * Tidak diekspor: password, kode akses guru, dan semua data riset (placement, pre/post-test, treatment).
 *
 * Jalankan dari folder yang sudah punya firebase-admin, misalnya tools/research di repo Flutter:
 *   node export_vocably.js --project vocably-idn-en --out "C:\vocably-private\vocably-export.json"
 */
const fs = require('node:fs');
const path = require('node:path');
const { createRequire } = require('node:module');

// Koleksi dan field yang boleh keluar. Field lain sengaja diabaikan.
const COLLECTIONS = {
  users: ['email', 'name', 'role', 'createdAt'],
  vocabWords: ['word', 'meanings', 'cefrLevel', 'topics', 'source', 'addedByTeacherId'],
  targetWordSets: ['teacherId', 'wordIds', 'cefrLevel', 'startAt', 'endAt', 'targetStudentIds', 'createdAt'],
  learningSessions: ['studentId', 'wordIds', 'sourceType', 'currentPhase', 'storyTitle', 'storyContent',
    'storyTranslation', 'clozeTestResult', 'cowriteTranscript', 'cowriteWordsUsedCorrectly', 'startedAt', 'completedAt'],
  learningProgress: ['studentId', 'wordId', 'learnedStatus', 'masteryStatus', 'firstLearnedAt', 'lastUpdatedAt', 'lastSessionId'],
};

function argument(name) {
  const index = process.argv.indexOf(`--${name}`);
  return index === -1 ? undefined : process.argv[index + 1];
}

function plain(value) {
  if (value && typeof value.toDate === 'function') return value.toDate().toISOString();
  if (Array.isArray(value)) return value.map(plain);
  if (value && typeof value === 'object') {
    return Object.fromEntries(Object.entries(value).map(([key, item]) => [key, plain(item)]));
  }
  return value;
}

function insideGitRepo(directory) {
  for (let current = directory; ; current = path.dirname(current)) {
    if (fs.existsSync(path.join(current, '.git'))) return true;
    if (path.dirname(current) === current) return false;
  }
}

async function main() {
  const projectId = argument('project');
  const out = argument('out') && path.resolve(argument('out'));
  if (!projectId || !out) throw new Error('Pakai: node export_vocably.js --project <id> --out <file.json>');
  if (!fs.existsSync(path.dirname(out))) throw new Error(`Folder ${path.dirname(out)} belum ada. Buat dulu.`);
  if (insideGitRepo(path.dirname(out))) throw new Error('File ekspor memuat data pribadi. Pilih folder di luar repo Git.');
  if (fs.existsSync(out)) throw new Error(`${out} sudah ada. Pilih nama lain atau hapus file lama.`);

  const load = createRequire(path.join(process.cwd(), 'package.json'));
  const { initializeApp, applicationDefault } = load('firebase-admin/app');
  const { getFirestore } = load('firebase-admin/firestore');
  initializeApp(process.env.FIRESTORE_EMULATOR_HOST ? { projectId } : { projectId, credential: applicationDefault() });
  const db = getFirestore();

  const data = { format: 'vocably-firebase-export-1', projectId, exportedAt: new Date().toISOString() };
  for (const [name, fields] of Object.entries(COLLECTIONS)) {
    const snapshot = await db.collection(name).get();
    // Set sesi riset memakai koleksi yang sama dengan target guru, jadi disaring di sini.
    const docs = snapshot.docs.filter((doc) => !(name === 'targetWordSets' && doc.get('research')));
    data[name] = docs.map((doc) => {
      const source = doc.data();
      const picked = { id: doc.id };
      for (const field of fields) if (source[field] !== undefined) picked[field] = plain(source[field]);
      return picked;
    });
    console.log(`${name}: ${data[name].length}`);
  }

  fs.writeFileSync(out, JSON.stringify(data), { mode: 0o600, flag: 'wx' });
  console.log(`Selesai. File tersimpan di ${out}`);
}

main().catch((error) => {
  console.error(`Gagal: ${error.message}`);
  process.exitCode = 1;
});
