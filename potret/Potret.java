package pvtk;

import android.content.Context;
import java.io.File;
import java.io.FileOutputStream;
import java.io.InputStream;
import java.io.OutputStream;

/** Klien membaca potret pet dari files/sjolani/ tetapi tidak pernah mengunduhnya, jadi disalin dari assets saat dibuka. */
public final class Potret {
    public static void pasang(Context c) {
        try {
            File dir = new File(c.getFilesDir(), "sjolani");
            dir.mkdirs();
            byte[] buffer = new byte[4096];
            for (String name : c.getAssets().list("potret")) {
                InputStream in = c.getAssets().open("potret/" + name);
                try {
                    OutputStream out = new FileOutputStream(new File(dir, name));
                    try {
                        for (int n; (n = in.read(buffer)) > 0; ) {
                            out.write(buffer, 0, n);
                        }
                    } finally {
                        out.close();
                    }
                } finally {
                    in.close();
                }
            }
        } catch (Throwable ignored) {
            // potret hanya hiasan; game tetap jalan tanpanya
        }
    }
}
