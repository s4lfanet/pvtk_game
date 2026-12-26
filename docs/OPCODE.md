# Opcode klien

Diekstrak otomatis dari nama fungsi klien; belum diverifikasi satu per satu. Yang dibuat di server: lihat `backend/src/game.rs`.

| Opcode | Dikirim klien | Handler balasan/masuk |
|---|---|---|
| 1 | createFirstGameServerMsg, createPhotoUpLoad | processFirstGameServerMsg |
| 2 | createPlayerEnterMsg | processPlayerEnterMsg |
| 3 | createPlayerLoginOutMsg, createPhotoViewList | processPlayerLogoutMsg |
| 4 | createPhotoView |  |
| 5 | createPhotoCommentListMsg | processGameServerErrorNotify |
| 6 |  |  |
| 7 |  |  |
| 8 |  |  |
| 5000 | createCheckEditionMsg | processCheckEditionMsg |
| 5001 | createUserRegisterMsg | processUserRegisterMsg |
| 5002 | createUserLoginMsg | processUserLoginMsg |
| 5003 | createAutoCreatePlayer | processNoHandlerMesssgae |
| 5006 | createGameLineMsg |  |
| 5007 | createAreaLineListMsg | processAreaLineListMsg |
| 5008 | createCheckHttpMsg | processCheckHttpMsg |
| 5009 | createResetPassword | processMessage |
| 5010 | createFindPassword | processMessage |
| 5011 | createCancelBind | processMessage |
| 5012 | createLockPlayer | processMessage |
| 5015 |  | processNoHandlerMesssgae |
| 5017 |  | processNoHandlerMesssgae |
| 10001 | createPLayerListMsg | processListPlayerMsg |
| 10002 | createAddPlayerMsg | processAddPlayerMsg |
| 10003 | createDelPlayerMsg | processDelPlayerMsg |
| 10004 | createCancelDelPlayerMsg | processCancelDelPlayerMsg |
| 10005 | createAutoCreateActor | processMessage |
| 10006 | createModifyPlayerName | processNoHandlerMesssgae |
| 10007 | createModifyActorName | processNoHandlerMesssgae |
| 10008 |  | processMessage |
| 10009 |  | processMessage |
| 10010 |  | processMessage |
| 10011 |  | processNoHandlerMesssgae |
| 10012 |  | processAdvertisement |
| 10014 |  | processMessage |
| 10501 |  | processSendEnterMap |
| 10502 |  | processSendLeaveMap |
| 10503 | createWorldDataMessage | processWorldDataMsg |
| 10504 | createMoveMessage |  |
| 10505 | createOtherMoveMessage | processOtherMoveTo |
| 10506 | createJumpMapMessage | processJumpMapMsg |
| 10507 |  | processIconChangeMessage |
| 10508 | createPlayerEvent | processPlayerEventMsg |
| 10509 |  | processShowTextMsg |
| 10510 | createJumpCityMessage | processJumpCityMsg |
| 10511 | createBrowseCityInfoMsg | processBrowseCityInfoMsg |
| 10512 | createGetCityMoneyMsg | processCityHandlerMsg |
| 10513 | createModifyCityNameMsg | processCityHandlerMsg |
| 10514 | createModifyCitySignMsg | processCityHandlerMsg |
| 10515 |  | processCityCountryReflashMsg |
| 10516 |  | processMapUpdateMsg |
| 10517 | createSetRebornMapMsg | processSetRebornMapMsg |
| 10518 | createAutoMoveMsg | processNoHandlerMesssgae |
| 10519 | createGetNPCData | processNoHandlerMesssgae |
| 10520 | createGetSpriteMessage | processGetSpriteMessage |
| 10521 | createWorldMapMsg | processNoHandlerMesssgae |
| 10522 | createWorldMapListMsg | processMessage |
| 10523 | createWorldMapEnterMsg | processMessage |
| 10524 | createWroldMapVIPEnterMsg | processMessage |
| 10525 |  | processNoHandlerMesssgae |
| 10527 |  | GameWorld.doAutoMove |
| 10534 |  | processNoHandlerMesssgae |
| 10535 |  | processNoHandlerMesssgae |
| 10536 | processDataMapImageMsg | processNoHandlerMesssgae |
| 11003 | createAttrAddMessage | processAttributeAddMsg |
| 11004 |  | processAttributeUpdateMsg |
| 11005 |  | processModeChangeMessage |
| 11006 | createChangeSettingMessgae | processSettingChangeMessage |
| 11007 | createMailListMsg | processMailListMsg |
| 11008 | createMailDetailMsg | processMailDetailMsg |
| 11009 | createMailSendMsg | processMailSendMsg |
| 11010 | createMailSendGMMsg | processMailSendGMMsg |
| 11011 | createMailAttachMsg | processMailAttachMsg |
| 11012 | createMailBackMsg | processMailBackMsg |
| 11013 | createMailDeleteMsg | processMailDeleteMsg |
| 11014 |  | processMailNotifyMsg |
| 11015 | createPhotoDel | processPhotoHandler |
| 11016 | createPhotoUpDownMsg | processPhotoHandler |
| 11017 | createPhotoContentMsg | processPhotoHandler |
| 11018 | createPhotoLoveMsg | processPhotoHandler |
| 11019 | createPhotoAlbumsMsg | processPhotoHandler |
| 11020 | createGetAlbumsListMsg | processGetAlbumsListMsg |
| 11021 | createPlayerCardGenerateMsg | processPhotoHandler |
| 11022 | createPlayerCardViewMsg | processPhotoHandler |
| 11023 | createAchieveGetInfo | processAchieveGetInfo |
| 11024 | createAchieveList | processAchieveList |
| 11025 | createAchieveGainReward | processAchieveGainReward |
| 11026 | createAchieveTitleList | processAchieveTitleList |
| 11027 | createAchieveUseTitle | processAchieveUseTitle |
| 11028 |  | processNoHandlerMesssgae |
| 11029 | createPayInfoBill | processMessage |
| 11030 | createPayInfoZhiFuBao | processMessage |
| 11031 | createMailNewNotice | processMessage |
| 11032 | createQQPay |  |
| 11033 | create91Pay | processMessage |
| 11034 | createMailSeeItem | processMessage |
| 11037 |  | processAttributeUpdateMsg2 |
| 11038 | createModifyActorNameByItem | processNoHandlerMesssgae |
| 11039 |  | processNoHandlerMesssgae |
| 11040 |  | processMessage |
| 11041 |  | processMessage |
| 11042 |  | processNoHandlerMesssgae |
| 11043 |  | processNoHandlerMesssgae |
| 11044 |  | processMessage |
| 11045 |  | processMessage |
| 11047 |  | setMsgTag |
| 11048 |  | processMessage |
| 11049 |  | processMessage |
| 11050 |  | processNoHandlerMesssgae |
| 11051 |  | processMessage |
| 11052 |  | processMessage |
| 11053 |  | processNoHandlerMesssgae |
| 11054 |  | processMessage |
| 11055 |  | processNoHandlerMesssgae |
| 11056 |  | processMessage |
| 11057 |  | processMessage |
| 11058 |  | processVipChangeMessage |
| 11059 |  | processMessage |
| 11060 |  | processMessage |
| 11062 |  | processNoHandlerMesssgae |
| 11063 |  | processNoHandlerMesssgae |
| 11064 |  | processNoHandlerMesssgae |
| 11065 |  | processNoHandlerMesssgae |
| 11066 | createUCPay_Android | processMessage |
| 11067 | createUCPayInfoList | processNoHandlerMesssgae |
| 11068 |  | processMessage |
| 11069 |  | processMessage |
| 11071 |  | processNoHandlerMesssgae |
| 11072 | createUCPay_Android | processMessage |
| 11073 |  | processNoHandlerMesssgae |
| 11075 |  | processLoginRewardMsg |
| 11077 |  | processNoHandlerMesssgae |
| 11078 | createPayDescribe | processMessage |
| 11080 |  | processNoHandlerMesssgae |
| 11081 | createUCPay_Java | processMessage |
| 11083 |  | processNoHandlerMesssgae |
| 11089 | createAndroidQQPay |  |
| 11090 | createQiHooPay | processMessage |
| 11097 |  | processNoHandlerMesssgae |
| 11106 |  | processNoHandlerMesssgae |
| 11107 |  | processNoHandlerMesssgae |
| 11108 |  | OnLineReWard.doPushOnLineReWardInfo |
| 11109 |  | processNoHandlerMesssgae |
| 11110 |  | ChatUp.doChatUpRefresh |
| 11111 |  | processNoHandlerMesssgae |
| 11112 |  | ChatUp.doChatUpRefresh |
| 11113 |  | processNoHandlerMesssgae |
| 11114 |  | GuideManager.doGuidePush |
| 11115 |  | LoginLotteryDraw.doPushIsOpen |
| 11116 |  | GameWorld.doGetIsOpen |
| 11120 |  | processNoHandlerMesssgae |
| 11121 |  | processNoHandlerMesssgae |
| 11125 |  | processNoHandlerMesssgae |
| 11126 |  | processNoHandlerMesssgae |
| 11130 |  | processNoHandlerMesssgae |
| 11142 |  | PlayerTurnMonster.doChangeTurnMonsterPush |
| 11146 |  | processNoHandlerMesssgae |
| 11147 |  | processNoHandlerMesssgae |
| 11148 |  | processNoHandlerMesssgae |
| 11149 |  | processNoHandlerMesssgae |
| 11150 |  | processNoHandlerMesssgae |
| 11151 |  | processNoHandlerMesssgae |
| 11160 |  | processNoHandlerMesssgae |
| 11161 |  | processNoHandlerMesssgae |
| 11163 | createRelationTutorList | processRelationTutorList |
| 11501 | createGetSuitInfoMsg | processGetSuitInfoMsg |
| 11502 |  | processMessage |
| 11503 | createCombinShop | processMessage |
| 11504 | createCombinItem | processNoHandlerMesssgae |
| 11505 | createCombinConfirm | processMessage |
| 11506 |  | processNoHandlerMesssgae |
| 11507 |  | processMessage |
| 11508 |  | processNoHandlerMesssgae |
| 11509 |  | processNoHandlerMesssgae |
| 11510 |  | processMessage |
| 11511 |  | processMessage |
| 11512 |  | processMessage |
| 11513 |  | processMessage |
| 11514 |  | processMessage |
| 11515 |  | processMessage |
| 11516 |  | processMessage |
| 11517 |  | processMessage |
| 11518 |  | processMessage |
| 11519 |  | processNoHandlerMesssgae |
| 11520 |  | processNoHandlerMesssgae |
| 11521 |  | processNoHandlerMesssgae |
| 11522 | createPlayerEnchantShopStartMsg | processPlayerEnchantShopStartMsg |
| 11523 | createPlayerEnchantShopEndMsg | processPlayerEnchantShopEndMsg |
| 11524 |  | processNoHandlerMesssgae |
| 11525 | createPlayerEnchantShopItemListMsg | processPlayerEnchantShopItemListMsg |
| 11526 | createPlayerEnchantShopRecordMsg | processPlayerEnchantShopRecordMsg |
| 11527 |  | processNoHandlerMesssgae |
| 11528 |  | processNoHandlerMesssgae |
| 11529 |  | processNoHandlerMesssgae |
| 12001 | createPlayerBagMessage | processPlayerBagMsg |
| 12003 | createBagRefreshMsg | processBagRefreshMsg |
| 12004 | createItemShopListMsg | processItemShopListMsg |
| 12005 | createItemShopBuy | processNoHandlerMesssgae |
| 12006 | createItemShopSell | processItemShopSell |
| 12007 | createPlayerShopStartMsg | processPlayerShopStartMsg |
| 12008 | createPlayerShopEndMsg | processPlayerShopEndMsg |
| 12010 | createPlayerShopItemListMsg | processPlayerShopItemListMsg |
| 12011 | createPlayerShopBuyMsg | processPlayerShopBuyMsg |
| 12012 | createPlayerShopRecordMsg | processPlayerShopRecordMsg |
| 12013 |  | processPlayerShopNotifyMsg |
| 12014 |  | processPlayerShopHasNotifyMsg |
| 12015 | createIdentifyAsk | processIdentifyAsk |
| 12016 | createItemInfoMsg | processItemInfoMsg |
| 12017 | createStorageListMsg | processMessage |
| 12018 | createStorageOperateMsg | processMessage |
| 12019 |  | processMessage |
| 12020 | createIntegralShop | processMessage |
| 12021 | createIntegralBuy | processNoHandlerMesssgae |
| 12022 |  | processMessage |
| 12023 |  | processBagRepaitByTeam |
| 12024 | createVIPStorageListMsg | processMessage |
| 12025 | createVIPStorageOperateMsg | processMessage |
| 12026 |  | processNoHandlerMesssgae |
| 12027 |  | GameWorld.doAutoEquipUpdatedata |
| 12029 |  | processMessage |
| 12030 |  | processMessage |
| 12031 |  | processTaskGetPetMessage |
| 12032 |  | processNoHandlerMesssgae |
| 12033 |  | processNoHandlerMesssgae |
| 12034 |  | processNoHandlerMesssgae |
| 12035 |  | processNoHandlerMesssgae |
| 12036 |  | processNoHandlerMesssgae |
| 12037 |  | processNoHandlerMesssgae |
| 12039 |  | processNoHandlerMesssgae |
| 12040 |  | processNoHandlerMesssgae |
| 12041 |  | processNoHandlerMesssgae |
| 12042 |  | processNoHandlerMesssgae |
| 12043 |  | processPlayerTrunMonsterNotifyMsg |
| 12044 |  | processNoHandlerMesssgae |
| 12049 |  | processCombatPointMsg |
| 12050 | createHightVIPStorageListMsg | processMessage |
| 12051 | createHightVIPStorageOperateMsg | processMessage |
| 12052 | createPlayerMaxVIPMsg | processNoHandlerMesssgae |
| 12501 | createEnterLocalBattle |  |
| 12502 |  | processLocalBattleReward |
| 12503 | createEnterRemoteBattle | processEnterRemoteBattle |
| 12504 |  | processRemoteBattleNotify |
| 12505 | createBattlePlan |  |
| 12506 | createBattleUpdate | processBattleUpdate |
| 12507 | createPKAskMsg | processReqAskMsg |
| 12508 | createFightSeeInterMsg | processEnterRemoteBattle |
| 12509 | createFightSeeQuitMsg | processBattleSeeExit |
| 12510 |  | processNoHandlerMesssgae |
| 12511 |  | processNoHandlerMesssgae |
| 12512 |  | SkyArena.doEnterSkyArena |
| 12513 |  | processNoHandlerMesssgae |
| 12514 |  | processNoHandlerMesssgae |
| 12515 |  | SkyArena.doclearSkyArena |
| 12516 | createSkyArenaRefresh | SkyArena.doSkyArenaRefresh |
| 12517 |  | processNoHandlerMesssgae |
| 12518 |  | processNoHandlerMesssgae |
| 12519 |  | processNoHandlerMesssgae |
| 12520 |  | processNoHandlerMesssgae |
| 12521 |  | processNoHandlerMesssgae |
| 12522 |  | processNoHandlerMesssgae |
| 12523 |  | processNoHandlerMesssgae |
| 12524 |  | processNoHandlerMesssgae |
| 12525 |  | processNoHandlerMesssgae |
| 12527 |  | processNoHandlerMesssgae |
| 12528 |  | processNoHandlerMesssgae |
| 12529 |  | processNoHandlerMesssgae |
| 12530 |  | processNoHandlerMesssgae |
| 12531 |  | NewArena.doPushRefresh |
| 12532 |  | processNoHandlerMesssgae |
| 13001 | createMonsterBookList | processNoHandlerMesssgae |
| 13002 | createMonsterBookDetail | processMonsterBookDetailMsg |
| 13501 | createInviteTeamMsg | processReqAskMsg |
| 13502 |  | processJoinTeamMsg |
| 13503 |  | processLeaveTeamMsg |
| 13504 |  | processChangeLeaderMsg |
| 13505 |  | processDismissTeamMsg |
| 13506 |  | processTeamSetMsg |
| 13507 | createSelfLeaveTeamMsg | processSelfLeaveTeamMsg |
| 13508 |  | processDataTeamMsg |
| 13509 | createChatMsg | processChatSubmit |
| 13510 |  | processChatMessageReceive |
| 13511 |  | processChatMessageReceive |
| 13512 |  | processChatMessageReceive |
| 13513 |  | processChatMessageReceive |
| 13514 |  | processChatMessageReceive |
| 13515 |  | processChatMessageReceive |
| 13516 | createGoodsSellFind | processGoodsSellFind |
| 13517 | createGoodsSellBuy | processGoodsSellBuy |
| 13518 | createGoodsSellSubmit | processGoodsSellSubmit |
| 13519 | createGoodsSellRetrieve | processGoodsSellRetrieve |
| 13520 | createGoodsSellList | processGoodsSellList |
| 13521 | createGoodsPurchaseSubmit | processGoodsPurchaseSubmit |
| 13522 | createGoodsPurchaseCancel | processGoodsPurchaseCancel |
| 13523 | createGoodsPurchaseGet | processGoodsPurchaseGet |
| 13524 | createGoodsPurchaseMyList | processGoodsPurchaseMyList |
| 13525 | createGoodsPurchaseList | processGoodsPurchaseList |
| 13526 | createGoodsProvideMsg | processGoodsProvideMsg |
| 13527 | createGoodsAutoProvide | processGoodsAutoProvide |
| 13528 | createGoodsPurchaseTypeList | processGoodsPurchaseTypeList |
| 13529 | createRelationList | processRelationList |
| 13530 |  | processRelationAdd |
| 13531 | createRelationDel | processRelationDel |
| 13532 | createPlayerSee | processPlayerSee |
| 13533 | createRelationFly | processNoHandlerMesssgae |
| 13534 | createChatSeeItem | processMessage |
| 13535 | createChatSeeMission | processMessage |
| 13536 | createRelationAddMaster | processMessage |
| 13537 | createRelationDelMaster | processNoHandlerMesssgae |
| 13538 | createPartnerFly | processMessage |
| 13539 | createPartnerAdd | processMessage |
| 13540 | createPartnerDel | processMessage |
| 13541 |  | setMsgTag |
| 13542 |  | setMsgTag |
| 13543 |  | setMsgTag |
| 13544 |  | processMessage |
| 13545 |  | processMessage |
| 13546 |  | processMessage |
| 13547 |  | processMessage |
| 13548 |  | processNoHandlerMesssgae |
| 13550 |  | processChatMessageReceive |
| 13551 |  | processNoHandlerMesssgae |
| 13552 |  | processNoHandlerMesssgae |
| 13554 |  | processServerChatMessageReceive |
| 13555 | createMarryWishList | processMarryWishList |
| 13556 |  | processWishList |
| 13557 |  | processMarryList |
| 13558 | createSendLuckMoney | processRedPacket |
| 14001 | createBrowseSkillShop | processNoHandlerMesssgae |
| 14002 | createLearnSkill | processNoHandlerMesssgae |
| 14003 | createDropSkill | processDropSkill |
| 14004 | createAutoSkillMsg | processAutoSkill |
| 14005 |  | processAutoSkill |
| 14006 | createDropSkillOneLevel | processDropSkill |
| 14007 |  | processMessage |
| 14008 |  | processMessage |
| 14009 |  | processMessage |
| 14010 |  | processMessage |
| 14011 |  | Skill.updatePlayerSkill |
| 14012 |  | processNoHandlerMesssgae |
| 14013 |  | processNoHandlerMesssgae |
| 14014 |  | Skill.doUpdateFormation |
| 14015 |  | processNoHandlerMesssgae |
| 14016 |  | processMessage |
| 14017 |  | processMessage |
| 14501 | createGetMissionDataMsg | processGetMissionDataMsg |
| 14502 | createTastAcceptMsg | processTastAcceptMsg |
| 14503 | createTaskDeliverMsg | processTaskDeliverMsg |
| 14504 | createTaskAbandonMsg | processTaskAbandonMsg |
| 14505 |  | processMissionNPCStatus |
| 14506 |  | processMissionTeamMemberAccept |
| 14507 |  | processMissionTeamDeliver |
| 14508 |  | processEscortStartMsg |
| 14509 | createEscortPostQuit | processEscortPostQuit |
| 14510 | createEscortMoveMsg | processEscortMoveMsg |
| 14511 | createEscortRefreshMsg | processEscortRefreshMsg |
| 14512 | createTaskOffLineListMsg | processTaskOffLineListMsg |
| 14513 | createTaskOffLineActivateMsg | processTaskOffLineActivateMsg |
| 14514 | createEscortEventMsg | processEscortEventMsg |
| 14515 | createEscortRobList | processEscortRobList |
| 14516 | createEscortRob | processEscortRob |
| 14517 | createEscortListPlayer | processEscortListPlayer |
| 14518 | createTeamBossStart | TeamBoss.processTeamBoss |
| 14519 | createTeamBossRefresh | TeamBoss.doRefresh |
| 14520 | createTeamBossFight | processMessage |
| 14522 | createTeamBossQuit | processMessage |
| 14523 |  | TeamBoss.doOverNotice |
| 14524 | createTeamBossNotFight | processMessage |
| 14525 | createArenaEnter | Arena.doArenaRefresh |
| 14526 | createArenaRefresh | Arena.doArenaRefresh |
| 14527 | createArenaFight | processNoHandlerMesssgae |
| 14528 | createArenaExit | processMessage |
| 14529 |  | Arena.doOverNotice |
| 14531 |  | processMessage |
| 14532 |  | processMessage |
| 14533 |  | processMessage |
| 14534 |  | processNoHandlerMesssgae |
| 14535 | createNewEscortRobList | processNewEscortRobList |
| 14536 |  | processNoHandlerMesssgae |
| 14537 |  | processNoHandlerMesssgae |
| 14538 |  | processNoHandlerMesssgae |
| 14539 |  | processNoHandlerMesssgae |
| 14540 |  | Arena.doprocessEnteryArena |
| 14541 |  | processNoHandlerMesssgae |
| 14542 | createCountryBossRefresh | CountryBoss.doRefresh |
| 14543 | createCountryBossFight | processMessage |
| 14544 | createCountryBossQuit | processMessage |
| 14545 |  | CountryBoss.doCountryBossEnd |
| 14546 | createCountryBossNotFight | processMessage |
| 14547 |  | CountryBoss.processCountryBoss |
| 14548 |  | CountryBoss.doCountryBossGetScore |
| 14549 |  | processNoHandlerMesssgae |
| 14550 |  | processNoHandlerMesssgae |
| 14551 |  | processNoHandlerMesssgae |
| 14553 |  | processNoHandlerMesssgae |
| 14554 |  | processNoHandlerMesssgae |
| 14555 |  | Vitality.doGetPush |
| 14556 |  | processNoHandlerMesssgae |
| 14557 |  | processNoHandlerMesssgae |
| 14558 |  | processNoHandlerMesssgae |
| 14559 |  | processNoHandlerMesssgae |
| 14560 |  | Arena.doArenaRefresh |
| 14561 |  | Arena.doArenaRefresh |
| 14565 |  | processNoHandlerMesssgae |
| 14566 |  | processNoHandlerMesssgae |
| 14567 |  | processNoHandlerMesssgae |
| 14568 |  | processNoHandlerMesssgae |
| 14569 |  | processNoHandlerMesssgae |
| 14570 |  | processNoHandlerMesssgae |
| 14571 |  | processNoHandlerMesssgae |
| 14572 |  | processNoHandlerMesssgae |
| 14573 |  | processNoHandlerMesssgae |
| 14574 |  | processNoHandlerMesssgae |
| 14576 |  | processNoHandlerMesssgae |
| 14577 |  | processNoHandlerMesssgae |
| 14578 |  | processNoHandlerMesssgae |
| 14582 |  | processNoHandlerMesssgae |
| 14583 |  | processNoHandlerMesssgae |
| 14586 |  | processNoHandlerMesssgae |
| 15001 | createCountryCreateMsg | processCountryHandler |
| 15002 | createBrowseCountryInfoMsg | processCountryHandler |
| 15003 | createCountryActiveMsg | processCountryHandler |
| 15004 | createCountryListMsg | processCountryListHandler |
| 15005 |  | processCountryHandler |
| 15006 | createCountryRecruitMsg | processCountryHandler |
| 15007 | createCountryTaxRate | processCountryHandler |
| 15008 | createCountryEnterRate | processCountryHandler |
| 15009 | createJumpCountryMessage | processNoHandlerMesssgae |
| 15010 | createCountryInvite | processReqAskMsg |
| 15011 | createCountryApply | processCountryHandler |
| 15012 | createCountryMemberAppleListMsg | processNoHandlerMesssgae |
| 15013 | createCountryApplyDealMsg | processCountryHandler |
| 15014 | createCountryDelMemMsg | processCountryHandler |
| 15015 | createCountryLeaveMsg | processCountryHandler |
| 15016 | createCountryMemberListMsg | processNoHandlerMesssgae |
| 15017 |  | processCityCountryReflashMsg |
| 15018 | createCountryAdjustJobMessage | processMessage |
| 15019 | createCountryBecomeKingMessage | processMessage |
| 15020 | createCountryBuildingUpgradeMsg | processCountryHandler |
| 15021 | createCountryBuildingRemoveMsg | processCountryHandler |
| 15022 | createCountryBookMsg | processCountryHandler |
| 15023 | createCountryPeopleDonate | processMessage |
| 15024 | createCountryStoragePut | processMessage |
| 15025 | createCountryStorageDel | processMessage |
| 15026 | createCountryStorageList | processMessage |
| 15027 | createCountryStorageGet | processCountryStorageGet |
| 15028 | createCountryGetMission | processMessage |
| 15029 | createCountryPublishMission | processMessage |
| 15030 | createCountryAssingMission | processMessage |
| 15031 | createCountryAssignMem | processNoHandlerMesssgae |
| 15032 | createCountryAssignMission | processMessage |
| 15033 | createCountryValidMission | processMessage |
| 15034 | createCountryAfficheModifyMsg | processCountryHandler |
| 15035 |  | processCountryNotify |
| 15036 | createCountryGetAllMission | processMessage |
| 15037 | createCountryMainMenu | processMessage |
| 15038 | createCountryExchargeData | processNoHandlerMesssgae |
| 15039 | createCountryWarEnter | processCountryWarEnter |
| 15040 | createCountryWarUpdate | CountryWar.doRefresh |
| 15041 | createCountryWarArmyList | processNoHandlerMesssgae |
| 15042 | createCountryWarOperArmy | processMessage |
| 15043 |  | CountryWar.doRoundNotice |
| 15044 | createCountryWarCommandList | processNoHandlerMesssgae |
| 15045 | createCountryWarUseCommand | processNoHandlerMesssgae |
| 15046 | createWarDeclareList | processNoHandlerMesssgae |
| 15047 | createWarDeclare | processMessage |
| 15048 | createWarDeclareAsk | processMessage |
| 15049 | createWarBuildList | processMessage |
| 15050 | createWarBuildLevel | processMessage |
| 15051 | createWarAnswerInfo | processMessage |
| 15052 | createWarBattleList | processMessage |
| 15053 | createWarTextInfo | processMessage |
| 15054 | createSoldierApply | processMessage |
| 15055 | createSoldierList | processNoHandlerMesssgae |
| 15056 | createSoldierDealApply | processMessage |
| 15057 | createCampInfo | processMessage |
| 15058 | createWarUnionApplyHelp | processMessage |
| 15059 | createDeleteSoldier | processMessage |
| 15060 | createWinActionInfo | processMessage |
| 15061 | createWinActionDo | processMessage |
| 15062 | createWarUnionCreate | processMessage |
| 15063 | createWarUnionList | processNoHandlerMesssgae |
| 15064 | createWarUnionMy | processNoHandlerMesssgae |
| 15065 | createWarUnionApply | processMessage |
| 15066 | createWarUnionWarList | processNoHandlerMesssgae |
| 15067 | createWarUnionDealApply | processMessage |
| 15068 | createWarUnionDelMember | processMessage |
| 15069 | createWarUnionQuit | processMessage |
| 15070 | createWarUnionChange | processMessage |
| 15071 | createWarTopPlayer | processNoHandlerMesssgae |
| 15072 | createWarTopCountry | processNoHandlerMesssgae |
| 15073 | createWarTopCountryPlayer | processNoHandlerMesssgae |
| 15074 |  | processNoHandlerMesssgae |
| 15075 |  | processNoHandlerMesssgae |
| 15076 | createCommandCreateWarDeclareList | processNoHandlerMesssgae |
| 15077 | createCountrySetOnlineNotify | processCountryHandler |
| 15501 |  | processPetChangeNotifyMsg |
| 15502 | createPetSeeMsg | processPetSeeMsg |
| 15503 | createMercenaryListMsg | processMercenaryListMsg |
| 15504 | createMercenaryInfoMsg | processMercenaryInfoMsg |
| 15505 | createMercenaryBuyMsg | processNoHandlerMesssgae |
| 15506 | createMercenaryMyListMsg | processMercenaryMyListMsg |
| 15507 | createMercenaryMyInfoMsg | processMercenaryMyInfoMsg |
| 15508 | createMercenarySetStatusMsg | processMercenarySetStatusMsg |
| 15509 |  | processMercenaryNotifyMsg |
| 15510 | createMercenaryDelMsg | processMercenaryDelMsg |
| 15511 | createPetChangeName | processPetChangeName |
| 15512 | createPetInfoMsg | processPetInfoMsg |
| 15513 |  | Mercenary.doClearMyActivityMercenary |
| 15514 |  | processNoHandlerMesssgae |
| 15515 |  | processNoHandlerMesssgae |
| 15516 |  | processNoHandlerMesssgae |
| 15517 |  | processNoHandlerMesssgae |
| 16001 | createSystemHeartMsg |  |
| 16004 |  | setMsgTag |
| 16005 |  | setMsgTag |
| 16006 | createSpecialCodeMsg | processMessage |
| 16007 |  | processMessage |
| 16008 |  | processNoHandlerMesssgae |
| 16009 |  | processNoHandlerMesssgae |
| 16010 |  | processNoHandlerMesssgae |
| 16011 |  | processNoHandlerMesssgae |
| 16012 |  | processNoHandlerMesssgae |
| 16013 |  | processNoHandlerMesssgae |
| 16014 |  | processNoHandlerMesssgae |
| 16015 |  | processNoHandlerMesssgae |
| 16016 |  | processNoHandlerMesssgae |
| 16018 |  | processMessage |
| 16019 |  | GameWorld.updatePlayerMoney |
| 17001 | createPayInfoList, createCGAMEBilling | processNoHandlerMesssgae |
| 17002 | createSelectPayType, createCGAMEInGame, createGoogleCheck | processNoHandlerMesssgae |
| 17501 |  | processNoHandlerMesssgae |
| 17502 |  | processNoHandlerMesssgae |
| 17503 |  | processNoHandlerMesssgae |
| 17504 |  | processNoHandlerMesssgae |
| 17505 |  | processNoHandlerMesssgae |
