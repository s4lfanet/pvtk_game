package pvtk;

import android.app.Activity;
import android.app.AlertDialog;
import java.io.BufferedReader;
import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.InetSocketAddress;
import java.net.Socket;

/** Versi offline: menjalankan server Rust (lib/<abi>/libpvtk.so) di dalam HP saat game dibuka. */
public final class Server implements Runnable {
    private static final int PORT = 30000;
    private static boolean started;
    private final Activity app;

    private Server(Activity app) {
        this.app = app;
    }

    public static synchronized void mulai(Activity app) {
        if (!started) {
            started = true;
            new Thread(new Server(app), "pvtk-server").start();
        }
    }

    public void run() {
        try {
            if (hidup()) {
                return; // sisa server dari sesi sebelumnya masih jalan
            }
            sandi();
            InputStream out = perintah().start().getInputStream();
            OutputStream log = new FileOutputStream(new File(app.getFilesDir(), "server.log"));
            byte[] part = new byte[1024];
            for (int n; (n = out.read(part)) > 0; ) {
                log.write(part, 0, n);
                log.flush();
            }
            log.close();
        } catch (Exception e) {
            tampilkan("Server error", String.valueOf(e));
        }
        synchronized (Server.class) {
            started = false; // server berhenti: coba lagi saat layar game dibuat ulang
        }
    }

    private ProcessBuilder perintah(String... args) {
        String[] command = new String[args.length + 1];
        command[0] = app.getApplicationInfo().nativeLibraryDir + "/libpvtk.so";
        System.arraycopy(args, 0, command, 1, args.length);
        ProcessBuilder p = new ProcessBuilder(command).redirectErrorStream(true);
        p.environment().put("PVTK_DB", new File(app.getFilesDir(), "pvtk.sqlite").getPath());
        p.environment().put("PVTK_IP", "127.0.0.1");
        p.environment().put("PVTK_BIND", "127.0.0.1");
        p.environment().put("PVTK_NAME", "Offline");
        p.environment().put("PVTK_OPEN_REGISTER", "1");
        p.environment().put("TMPDIR", app.getCacheDir().getPath());
        return p;
    }

    /** Password panel admin hanya dicetak sekali, saat pertama dibuat. */
    private void sandi() throws Exception {
        Process p = perintah("password-panel").start();
        BufferedReader r = new BufferedReader(new InputStreamReader(p.getInputStream()));
        for (String line; (line = r.readLine()) != null; ) {
            if (line.startsWith("Password panel admin: ")) {
                tampilkan("Admin panel", "Open https://127.0.0.1:30000 in your browser while the game is running.\n\nPassword: "
                        + line.substring(22) + "\n\nTake a screenshot now. It is shown only once.");
            }
        }
        p.waitFor();
    }

    private static boolean hidup() {
        try {
            Socket s = new Socket();
            s.connect(new InetSocketAddress("127.0.0.1", PORT), 300);
            s.close();
            return true;
        } catch (Exception e) {
            return false;
        }
    }

    private void tampilkan(final String title, final String text) {
        app.runOnUiThread(new Runnable() {
            public void run() {
                new AlertDialog.Builder(app).setTitle(title).setMessage(text).setPositiveButton("OK", null).setCancelable(false).show();
            }
        });
    }
}
