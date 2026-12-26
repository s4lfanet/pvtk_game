package pvtk;

import android.app.Activity;
import android.app.Application;
import android.content.res.AssetFileDescriptor;
import android.media.AudioManager;
import android.media.MediaPlayer;
import android.os.Bundle;
import com.hz.main.GameCanvas;
import com.hz.main.GameWorld;

/** Musik latar: memilih lagu dari layar yang sedang tampil; berhenti saat aplikasi ditutup atau di latar belakang. */
public final class Musik implements Runnable, Application.ActivityLifecycleCallbacks {
    private static boolean mulai;
    private final Application app;
    private volatile int tampil;
    private MediaPlayer pemutar;
    private String lagu;

    private Musik(Application app) {
        this.app = app;
    }

    public static synchronized void mulai(Activity a) {
        if (mulai) {
            return;
        }
        mulai = true;
        try {
            a.setVolumeControlStream(AudioManager.STREAM_MUSIC);
            Musik m = new Musik(a.getApplication());
            m.app.registerActivityLifecycleCallbacks(m);
            Thread t = new Thread(m, "musik");
            t.setDaemon(true);
            t.start();
        } catch (Throwable e) {
            // game tetap jalan tanpa musik
        }
    }

    private static String pilih() {
        int s = GameCanvas.gStage;
        if (s == GameCanvas.STAGE_BATTLE || s == GameCanvas.STAGE_BATTLE_START) {
            return "att";
        }
        if (s == GameCanvas.STAGE_WORLD) {
            return GameWorld.getCurMapID() == 2 ? "wild" : "city";   // peta 2 = medan pertempuran
        }
        return s <= GameCanvas.STAGE_GAME_AREA_LINE ? "main" : null; // null = biarkan lagu sekarang (mis. saat memuat)
    }

    public void run() {
        while (true) {
            try {
                Thread.sleep(500);
                if (tampil <= 0) {
                    if (pemutar != null && pemutar.isPlaying()) {
                        pemutar.pause();
                    }
                    continue;
                }
                String mau = pilih();
                if (mau != null && !mau.equals(lagu)) {
                    lagu = mau;
                    putar(mau);
                } else if (pemutar != null && !pemutar.isPlaying()) {
                    pemutar.start();
                }
            } catch (Throwable e) {
                lepas();
            }
        }
    }

    private void putar(String nama) throws Exception {
        lepas();
        AssetFileDescriptor f = app.getAssets().openFd("music/" + nama + ".mp3");
        try {
            MediaPlayer p = new MediaPlayer();
            pemutar = p;
            p.setAudioStreamType(AudioManager.STREAM_MUSIC);
            p.setDataSource(f.getFileDescriptor(), f.getStartOffset(), f.getLength());
            p.setLooping(true);
            p.setVolume(0.6f, 0.6f);
            p.prepare();
            p.start();
        } finally {
            f.close();
        }
    }

    private void lepas() {
        if (pemutar != null) {
            pemutar.release();
            pemutar = null;
        }
    }

    public void onActivityStarted(Activity a) {
        tampil++;
    }

    public void onActivityStopped(Activity a) {
        tampil--;
    }

    public void onActivityCreated(Activity a, Bundle b) { }
    public void onActivityResumed(Activity a) { }
    public void onActivityPaused(Activity a) { }
    public void onActivitySaveInstanceState(Activity a, Bundle b) { }
    public void onActivityDestroyed(Activity a) { }
}
