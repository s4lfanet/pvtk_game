.class public final Lpvtk/Musik;
.super Ljava/lang/Object;
.source "Musik.java"

# interfaces
.implements Ljava/lang/Runnable;
.implements Landroid/app/Application$ActivityLifecycleCallbacks;


# static fields
.field private static mulai:Z


# instance fields
.field private final app:Landroid/app/Application;

.field private lagu:Ljava/lang/String;

.field private pemutar:Landroid/media/MediaPlayer;

.field private volatile tampil:I


# direct methods
.method private constructor <init>(Landroid/app/Application;)V
    .locals 0

    .prologue
    .line 20
    invoke-direct {p0}, Ljava/lang/Object;-><init>()V

    .line 21
    iput-object p1, p0, Lpvtk/Musik;->app:Landroid/app/Application;

    .line 22
    return-void
.end method

.method private lepas()V
    .locals 1

    .prologue
    .line 93
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    if-eqz v0, :cond_0

    .line 94
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    invoke-virtual {v0}, Landroid/media/MediaPlayer;->release()V

    .line 95
    const/4 v0, 0x0

    iput-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    .line 97
    :cond_0
    return-void
.end method

.method public static declared-synchronized mulai(Landroid/app/Activity;)V
    .locals 4

    .prologue
    .line 25
    const-class v1, Lpvtk/Musik;

    monitor-enter v1

    :try_start_0
    sget-boolean v0, Lpvtk/Musik;->mulai:Z
    :try_end_0
    .catchall {:try_start_0 .. :try_end_0} :catchall_0

    if-eqz v0, :cond_0

    .line 39
    :goto_0
    monitor-exit v1

    return-void

    .line 28
    :cond_0
    const/4 v0, 0x1

    :try_start_1
    sput-boolean v0, Lpvtk/Musik;->mulai:Z
    :try_end_1
    .catchall {:try_start_1 .. :try_end_1} :catchall_0

    .line 30
    const/4 v0, 0x3

    :try_start_2
    invoke-virtual {p0, v0}, Landroid/app/Activity;->setVolumeControlStream(I)V

    .line 31
    new-instance v0, Lpvtk/Musik;

    invoke-virtual {p0}, Landroid/app/Activity;->getApplication()Landroid/app/Application;

    move-result-object v2

    invoke-direct {v0, v2}, Lpvtk/Musik;-><init>(Landroid/app/Application;)V

    .line 32
    iget-object v2, v0, Lpvtk/Musik;->app:Landroid/app/Application;

    invoke-virtual {v2, v0}, Landroid/app/Application;->registerActivityLifecycleCallbacks(Landroid/app/Application$ActivityLifecycleCallbacks;)V

    .line 33
    new-instance v2, Ljava/lang/Thread;

    const-string v3, "musik"

    invoke-direct {v2, v0, v3}, Ljava/lang/Thread;-><init>(Ljava/lang/Runnable;Ljava/lang/String;)V

    .line 34
    const/4 v0, 0x1

    invoke-virtual {v2, v0}, Ljava/lang/Thread;->setDaemon(Z)V

    .line 35
    invoke-virtual {v2}, Ljava/lang/Thread;->start()V
    :try_end_2
    .catch Ljava/lang/Throwable; {:try_start_2 .. :try_end_2} :catch_0
    .catchall {:try_start_2 .. :try_end_2} :catchall_0

    goto :goto_0

    .line 36
    :catch_0
    move-exception v0

    goto :goto_0

    .line 25
    :catchall_0
    move-exception v0

    monitor-exit v1

    throw v0
.end method

.method private static pilih()Ljava/lang/String;
    .locals 2

    .prologue
    .line 42
    sget v0, Lcom/hz/main/GameCanvas;->gStage:I

    .line 43
    const/16 v1, 0x1f

    if-eq v0, v1, :cond_0

    const/16 v1, 0x1e

    if-ne v0, v1, :cond_1

    .line 44
    :cond_0
    const-string v0, "att"

    .line 49
    :goto_0
    return-object v0

    .line 46
    :cond_1
    const/16 v1, 0x14

    if-ne v0, v1, :cond_3

    .line 47
    invoke-static {}, Lcom/hz/main/GameWorld;->getCurMapID()I

    move-result v0

    const/4 v1, 0x2

    if-ne v0, v1, :cond_2

    const-string v0, "wild"

    goto :goto_0

    :cond_2
    const-string v0, "city"

    goto :goto_0

    .line 49
    :cond_3
    const/16 v1, 0x8

    if-gt v0, v1, :cond_4

    const-string v0, "main"

    goto :goto_0

    :cond_4
    const/4 v0, 0x0

    goto :goto_0
.end method

.method private putar(Ljava/lang/String;)V
    .locals 7
    .annotation system Ldalvik/annotation/Throws;
        value = {
            Ljava/lang/Exception;
        }
    .end annotation

    .prologue
    .line 76
    invoke-direct {p0}, Lpvtk/Musik;->lepas()V

    .line 77
    iget-object v0, p0, Lpvtk/Musik;->app:Landroid/app/Application;

    invoke-virtual {v0}, Landroid/app/Application;->getAssets()Landroid/content/res/AssetManager;

    move-result-object v0

    new-instance v1, Ljava/lang/StringBuilder;

    invoke-direct {v1}, Ljava/lang/StringBuilder;-><init>()V

    const-string v2, "music/"

    invoke-virtual {v1, v2}, Ljava/lang/StringBuilder;->append(Ljava/lang/String;)Ljava/lang/StringBuilder;

    move-result-object v1

    invoke-virtual {v1, p1}, Ljava/lang/StringBuilder;->append(Ljava/lang/String;)Ljava/lang/StringBuilder;

    move-result-object v1

    const-string v2, ".mp3"

    invoke-virtual {v1, v2}, Ljava/lang/StringBuilder;->append(Ljava/lang/String;)Ljava/lang/StringBuilder;

    move-result-object v1

    invoke-virtual {v1}, Ljava/lang/StringBuilder;->toString()Ljava/lang/String;

    move-result-object v1

    invoke-virtual {v0, v1}, Landroid/content/res/AssetManager;->openFd(Ljava/lang/String;)Landroid/content/res/AssetFileDescriptor;

    move-result-object v6

    .line 79
    :try_start_0
    new-instance v0, Landroid/media/MediaPlayer;

    invoke-direct {v0}, Landroid/media/MediaPlayer;-><init>()V

    .line 80
    iput-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    .line 81
    const/4 v1, 0x3

    invoke-virtual {v0, v1}, Landroid/media/MediaPlayer;->setAudioStreamType(I)V

    .line 82
    invoke-virtual {v6}, Landroid/content/res/AssetFileDescriptor;->getFileDescriptor()Ljava/io/FileDescriptor;

    move-result-object v1

    invoke-virtual {v6}, Landroid/content/res/AssetFileDescriptor;->getStartOffset()J

    move-result-wide v2

    invoke-virtual {v6}, Landroid/content/res/AssetFileDescriptor;->getLength()J

    move-result-wide v4

    invoke-virtual/range {v0 .. v5}, Landroid/media/MediaPlayer;->setDataSource(Ljava/io/FileDescriptor;JJ)V

    .line 83
    const/4 v1, 0x1

    invoke-virtual {v0, v1}, Landroid/media/MediaPlayer;->setLooping(Z)V

    .line 84
    const v1, 0x3f19999a    # 0.6f

    const v2, 0x3f19999a    # 0.6f

    invoke-virtual {v0, v1, v2}, Landroid/media/MediaPlayer;->setVolume(FF)V

    .line 85
    invoke-virtual {v0}, Landroid/media/MediaPlayer;->prepare()V

    .line 86
    invoke-virtual {v0}, Landroid/media/MediaPlayer;->start()V
    :try_end_0
    .catchall {:try_start_0 .. :try_end_0} :catchall_0

    .line 88
    invoke-virtual {v6}, Landroid/content/res/AssetFileDescriptor;->close()V

    .line 90
    return-void

    .line 88
    :catchall_0
    move-exception v0

    invoke-virtual {v6}, Landroid/content/res/AssetFileDescriptor;->close()V

    .line 89
    throw v0
.end method


# virtual methods
.method public onActivityCreated(Landroid/app/Activity;Landroid/os/Bundle;)V
    .locals 0

    .prologue
    .line 107
    return-void
.end method

.method public onActivityDestroyed(Landroid/app/Activity;)V
    .locals 0

    .prologue
    .line 111
    return-void
.end method

.method public onActivityPaused(Landroid/app/Activity;)V
    .locals 0

    .prologue
    .line 109
    return-void
.end method

.method public onActivityResumed(Landroid/app/Activity;)V
    .locals 0

    .prologue
    .line 108
    return-void
.end method

.method public onActivitySaveInstanceState(Landroid/app/Activity;Landroid/os/Bundle;)V
    .locals 0

    .prologue
    .line 110
    return-void
.end method

.method public onActivityStarted(Landroid/app/Activity;)V
    .locals 1

    .prologue
    .line 100
    iget v0, p0, Lpvtk/Musik;->tampil:I

    add-int/lit8 v0, v0, 0x1

    iput v0, p0, Lpvtk/Musik;->tampil:I

    .line 101
    return-void
.end method

.method public onActivityStopped(Landroid/app/Activity;)V
    .locals 1

    .prologue
    .line 104
    iget v0, p0, Lpvtk/Musik;->tampil:I

    add-int/lit8 v0, v0, -0x1

    iput v0, p0, Lpvtk/Musik;->tampil:I

    .line 105
    return-void
.end method

.method public run()V
    .locals 2

    .prologue
    .line 55
    :cond_0
    :goto_0
    const-wide/16 v0, 0x1f4

    :try_start_0
    invoke-static {v0, v1}, Ljava/lang/Thread;->sleep(J)V

    .line 56
    iget v0, p0, Lpvtk/Musik;->tampil:I

    if-gtz v0, :cond_1

    .line 57
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    if-eqz v0, :cond_0

    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    invoke-virtual {v0}, Landroid/media/MediaPlayer;->isPlaying()Z

    move-result v0

    if-eqz v0, :cond_0

    .line 58
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    invoke-virtual {v0}, Landroid/media/MediaPlayer;->pause()V
    :try_end_0
    .catch Ljava/lang/Throwable; {:try_start_0 .. :try_end_0} :catch_0

    goto :goto_0

    .line 69
    :catch_0
    move-exception v0

    .line 70
    invoke-direct {p0}, Lpvtk/Musik;->lepas()V

    goto :goto_0

    .line 62
    :cond_1
    :try_start_1
    invoke-static {}, Lpvtk/Musik;->pilih()Ljava/lang/String;

    move-result-object v0

    .line 63
    if-eqz v0, :cond_2

    iget-object v1, p0, Lpvtk/Musik;->lagu:Ljava/lang/String;

    invoke-virtual {v0, v1}, Ljava/lang/String;->equals(Ljava/lang/Object;)Z

    move-result v1

    if-nez v1, :cond_2

    .line 64
    iput-object v0, p0, Lpvtk/Musik;->lagu:Ljava/lang/String;

    .line 65
    invoke-direct {p0, v0}, Lpvtk/Musik;->putar(Ljava/lang/String;)V

    goto :goto_0

    .line 66
    :cond_2
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    if-eqz v0, :cond_0

    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    invoke-virtual {v0}, Landroid/media/MediaPlayer;->isPlaying()Z

    move-result v0

    if-nez v0, :cond_0

    .line 67
    iget-object v0, p0, Lpvtk/Musik;->pemutar:Landroid/media/MediaPlayer;

    invoke-virtual {v0}, Landroid/media/MediaPlayer;->start()V
    :try_end_1
    .catch Ljava/lang/Throwable; {:try_start_1 .. :try_end_1} :catch_0

    goto :goto_0
.end method
